#!/usr/bin/env python3
"""Generates resources/animations/celebration.lottie: a burst of gold
8-point stars around a central star. Run: python3 resources/art/celebration_lottie.py
dotLottie v1 = zip of manifest.json + animations/<id>.json (Lottie 5.7 JSON)."""
import json, math, os, zipfile

FPS, END, SIZE = 60, 110, 400
GOLD, GOLD_LIGHT, CREAM = (0.722, 0.569, 0.227), (0.890, 0.812, 0.596), (0.984, 0.973, 0.941)
EASE_OUT = {"i": {"x": [0.2], "y": [1]}, "o": {"x": [0.35], "y": [0]}}


def static(v):
    return {"a": 0, "k": v}


def animated(frames):
    """frames: list of (t, value). Values may be scalars or lists."""
    keys = []
    for idx, (t, v) in enumerate(frames):
        k = {"t": t, "s": v if isinstance(v, list) else [v]}
        if idx < len(frames) - 1:
            k.update(EASE_OUT)
        keys.append(k)
    return {"a": 1, "k": keys}


def star(outer, inner, color):
    return {
        "ty": "gr", "nm": "star",
        "it": [
            {"ty": "sr", "sy": 1, "d": 1, "nm": "shape",
             "pt": static(8), "p": static([0, 0]), "r": static(0),
             "ir": static(inner), "is": static(0), "or": static(outer), "os": static(0)},
            {"ty": "fl", "nm": "fill", "c": static([*color, 1]), "o": static(100), "r": 1},
            {"ty": "tr", "p": static([0, 0]), "a": static([0, 0]), "s": static([100, 100]),
             "r": static(0), "o": static(100), "sk": static(0), "sa": static(0)},
        ],
    }


def layer(index, name, shapes, position, scale, rotation, opacity):
    return {
        "ddd": 0, "ind": index, "ty": 4, "nm": name, "sr": 1, "ao": 0, "bm": 0,
        "ip": 0, "op": END, "st": 0,
        "ks": {"a": static([0, 0, 0]), "p": position, "s": scale, "r": rotation, "o": opacity},
        "shapes": shapes,
    }


def build():
    c = SIZE / 2
    layers = []
    burst = 12
    for i in range(burst):
        angle = (2 * math.pi / burst) * i - math.pi / 2
        radius = 150 if i % 2 == 0 else 115
        start = 6 + (i % 3) * 3
        x, y = c + radius * math.cos(angle), c + radius * math.sin(angle)
        color = GOLD if i % 2 == 0 else GOLD_LIGHT
        size = 16 if i % 2 == 0 else 11
        layers.append(layer(
            len(layers) + 1, f"spark {i}", [star(size, size * 0.45, color)],
            animated([(start, [c, c, 0]), (start + 40, [x, y, 0])]),
            animated([(start, [0, 0, 100]), (start + 18, [120, 120, 100]), (start + 50, [80, 80, 100]), (END, [0, 0, 100])]),
            animated([(start, 0), (END, 140 if i % 2 else -140)]),
            animated([(start, 0), (start + 8, 100), (start + 60, 100), (END, 0)]),
        ))
    # Central medallion: gold star over a cream-centred lighter star.
    centre_pos = static([c, c, 0])
    layers.append(layer(
        len(layers) + 1, "centre glow", [star(54, 30, GOLD_LIGHT)], centre_pos,
        animated([(0, [0, 0, 100]), (22, [118, 118, 100]), (36, [100, 100, 100]), (END, [100, 100, 100])]),
        animated([(0, -45), (60, 0)]),
        animated([(0, 0), (10, 70), (END, 70)]),
    ))
    layers.append(layer(
        len(layers) + 1, "centre star", [star(30, 14, CREAM), star(46, 24, GOLD)], centre_pos,
        animated([(4, [0, 0, 100]), (26, [115, 115, 100]), (40, [100, 100, 100]), (END, [100, 100, 100])]),
        animated([(4, 45), (64, 0)]),
        animated([(4, 0), (12, 100), (END, 100)]),
    ))
    # Lottie draws the first layer on top; put the centre stars on top of the sparks.
    layers.reverse()
    for n, l in enumerate(layers, start=1):
        l["ind"] = n
    return {"v": "5.7.4", "fr": FPS, "ip": 0, "op": END, "w": SIZE, "h": SIZE,
            "nm": "gold-stars", "ddd": 0, "assets": [], "layers": layers}


def main():
    root = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    out = os.path.join(root, "animations", "celebration.lottie")
    manifest = {"version": "1", "generator": "amal-muhasabah", "author": "amal-muhasabah",
                "animations": [{"id": "celebration", "speed": 1, "loop": False, "direction": 1, "playMode": "normal"}]}
    with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
        z.writestr("manifest.json", json.dumps(manifest))
        z.writestr("animations/celebration.json", json.dumps(build(), separators=(",", ":")))
    print(out, os.path.getsize(out), "bytes")


if __name__ == "__main__":
    main()
