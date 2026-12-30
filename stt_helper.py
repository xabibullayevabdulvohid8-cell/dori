"""Zero-key Speech-to-Text helper for Dori Vaqti Telegram bot.

Converts Telegram voice messages (.ogg/.oga/.mp3/.m4a) to 16kHz mono WAV via
imageio-ffmpeg and transcribes them using Google Web Speech (uz-UZ / ru-RU / en-US).
"""

import json
import os
import socket
import subprocess
import sys
import tempfile

from concurrent.futures import ThreadPoolExecutor

socket.setdefaulttimeout(8)


def convert_to_wav(src_path: str, wav_path: str) -> None:
    import imageio_ffmpeg

    ffmpeg_exe = imageio_ffmpeg.get_ffmpeg_exe()
    cmd = [
        ffmpeg_exe,
        "-loglevel",
        "error",
        "-y",
        "-threads",
        "1",
        "-i",
        src_path,
        "-ac",
        "1",
        "-ar",
        "16000",
        "-f",
        "wav",
        wav_path,
    ]
    proc = subprocess.run(
        cmd,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.PIPE,
        timeout=12,
        check=False,
    )
    if proc.returncode != 0 or not os.path.isfile(wav_path) or os.path.getsize(wav_path) < 100:
        err = proc.stderr.decode("utf-8", errors="replace").strip()
        raise RuntimeError(f"ffmpeg conversion failed ({proc.returncode}): {err[-300:]}")


def main() -> int:
    if hasattr(sys.stdout, "reconfigure"):
        sys.stdout.reconfigure(encoding="utf-8")
    if hasattr(sys.stderr, "reconfigure"):
        sys.stderr.reconfigure(encoding="utf-8")

    if len(sys.argv) < 2:
        print("Usage: stt_helper.py <audio_path> [uz|ru|en|auto]", file=sys.stderr)
        return 2

    src_path = sys.argv[1]
    lang_hint = (sys.argv[2] if len(sys.argv) >= 3 else "uz").lower().strip()

    if not os.path.isfile(src_path) or os.path.getsize(src_path) == 0:
        print("Input audio file missing or empty", file=sys.stderr)
        return 3

    lang_order = {
        "ru": ["ru-RU", "uz-UZ", "en-US"],
        "en": ["en-US", "uz-UZ", "ru-RU"],
    }.get(lang_hint, ["uz-UZ", "ru-RU", "en-US"])

    tmp_fd, wav_path = tempfile.mkstemp(suffix=".wav", prefix="doristt_")
    os.close(tmp_fd)

    try:
        convert_to_wav(src_path, wav_path)

        import speech_recognition as sr

        recognizer = sr.Recognizer()
        recognizer.energy_threshold = 200
        with sr.AudioFile(wav_path) as source:
            audio_data = recognizer.record(source)

        def recognize_lang(bcp47: str):
            try:
                raw = recognizer.recognize_google(audio_data, language=bcp47, show_all=True)
                alts = []
                if isinstance(raw, dict):
                    for item in raw.get("alternative") or []:
                        t = (item.get("transcript") or "").strip()
                        if t and t not in alts:
                            alts.append(t)
                elif isinstance(raw, str) and raw.strip():
                    alts.append(raw.strip())
                return (bcp47, alts[:5], None if alts else f"Empty({bcp47})")
            except sr.UnknownValueError:
                return (bcp47, [], f"UnknownValueError({bcp47})")
            except sr.RequestError as exc:
                return (bcp47, [], f"RequestError({bcp47}): {exc}")

        # For Uzbek voice notes, query uz-UZ AND ru-RU IN PARALLEL (zero extra wait!).
        # uz-UZ keeps Uzbek schedule/commands; ru-RU accurately recognizes pharmacy drug names.
        if lang_hint == "uz":
            with ThreadPoolExecutor(max_workers=2) as pool:
                f_uz = pool.submit(recognize_lang, "uz-UZ")
                f_ru = pool.submit(recognize_lang, "ru-RU")
                _, uz_alts, uz_err = f_uz.result()
                _, ru_alts, ru_err = f_ru.result()

            if uz_alts or ru_alts:
                primary_list = uz_alts if uz_alts else ru_alts
                print(json.dumps({
                    "text": primary_list[0],
                    "alternatives": uz_alts[:5],
                    "ru_alternatives": ru_alts[:5],
                    "language": "uz" if uz_alts else "ru",
                }, ensure_ascii=False))
                return 0
            last_err = f"{uz_err}; {ru_err}"
        else:
            last_err = None
            for bcp47 in lang_order:
                _, alternatives, err = recognize_lang(bcp47)
                if alternatives:
                    print(json.dumps({
                        "text": alternatives[0],
                        "alternatives": alternatives[:5],
                        "ru_alternatives": alternatives[:5] if bcp47.startswith("ru") else [],
                        "language": bcp47[:2],
                    }, ensure_ascii=False))
                    return 0
                if err and err.startswith("RequestError"):
                    print(err, file=sys.stderr)
                    return 4
                last_err = err

        print(f"Could not recognize speech: {last_err}", file=sys.stderr)
        return 5
    except Exception as exc:
        print(str(exc), file=sys.stderr)
        return 1
    finally:
        try:
            if os.path.isfile(wav_path):
                os.unlink(wav_path)
        except OSError:
            pass


if __name__ == "__main__":
    raise SystemExit(main())
