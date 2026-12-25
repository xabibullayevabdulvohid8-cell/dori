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

        last_err = None
        for bcp47 in lang_order:
            try:
                raw = recognizer.recognize_google(audio_data, language=bcp47, show_all=True)
                alternatives = []
                if isinstance(raw, dict):
                    for item in raw.get("alternative") or []:
                        t = (item.get("transcript") or "").strip()
                        if t and t not in alternatives:
                            alternatives.append(t)
                elif isinstance(raw, str) and raw.strip():
                    alternatives.append(raw.strip())
                if alternatives:
                    print(json.dumps({
                        "text": alternatives[0],
                        "alternatives": alternatives[:5],
                        "language": bcp47[:2],
                    }, ensure_ascii=False))
                    return 0
                last_err = f"Empty({bcp47})"
            except sr.UnknownValueError:
                last_err = f"UnknownValueError({bcp47})"
                continue
            except sr.RequestError as exc:
                print(f"Speech recognition request error ({bcp47}): {exc}", file=sys.stderr)
                return 4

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
