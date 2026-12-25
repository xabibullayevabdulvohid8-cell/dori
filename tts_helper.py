"""Synthesize fluent Uzbek / Russian / English speech to MP3 via Microsoft Edge Neural TTS."""
import asyncio
import sys
from pathlib import Path

import edge_tts


async def main() -> int:
    if len(sys.argv) != 5:
        print("Usage: tts_helper.py <voice> <rate> <text_file> <output_mp3>", file=sys.stderr)
        return 2

    voice, rate, text_file, output_mp3 = sys.argv[1:5]
    text = Path(text_file).read_text(encoding="utf-8").strip()
    if not text:
        print("Empty text", file=sys.stderr)
        return 3

    communicate = edge_tts.Communicate(text=text, voice=voice, rate=rate)
    await communicate.save(output_mp3)
    return 0


if __name__ == "__main__":
    raise SystemExit(asyncio.run(main()))
