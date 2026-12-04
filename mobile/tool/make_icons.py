"""The app icon: the EduSYS blue gradient with an open book (the mark on the welcome screen).

    python tool/make_icons.py     (from mobile/; needs Pillow and the cupertino_icons package in the pub cache)

Writes the iPhone icon set (square and opaque: iOS rounds the corners itself, and the App Store refuses
transparency) and the Android launcher icons (rounded, as older launchers show them as drawn).
"""
import glob
import os

from PIL import Image, ImageDraw, ImageFont

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
TOP, BOTTOM = (0x2F, 0x6F, 0xD6), (0x1B, 0x3F, 0x86)
BOOK = chr(0xF3E8)  # CupertinoIcons.book_fill


def icon_font(size):
    cache = os.environ.get('PUB_CACHE') or os.path.join(os.environ.get('LOCALAPPDATA', os.path.expanduser('~/.pub-cache')), 'Pub', 'Cache')
    found = sorted(glob.glob(os.path.join(cache, 'hosted', 'pub.dev', 'cupertino_icons-*', 'assets', 'CupertinoIcons.ttf')))
    if not found:
        raise SystemExit('CupertinoIcons.ttf not found: run flutter pub get first')
    return ImageFont.truetype(found[-1], size)


def master(size=1024):
    img = Image.new('RGB', (size, size))
    px = img.load()
    for y in range(size):  # diagonal gradient, top left to bottom right
        for x in range(size):
            t = (x + y) / (2 * (size - 1))
            px[x, y] = tuple(round(a + (b - a) * t) for a, b in zip(TOP, BOTTOM))
    draw = ImageDraw.Draw(img)
    font = icon_font(int(size * 0.56))
    box = draw.textbbox((0, 0), BOOK, font=font)
    w, h = box[2] - box[0], box[3] - box[1]
    draw.text(((size - w) / 2 - box[0], (size - h) / 2 - box[1] + size * 0.01), BOOK, font=font, fill=(255, 255, 255))
    return img


def ios(img):
    folder = os.path.join(ROOT, 'ios', 'Runner', 'Assets.xcassets', 'AppIcon.appiconset')
    for path in glob.glob(os.path.join(folder, 'Icon-App-*.png')):
        name = os.path.basename(path)  # Icon-App-83.5x83.5@2x.png
        points = float(name.split('-')[2].split('x')[0])
        scale = int(name.split('@')[1][0])
        px = round(points * scale)
        img.resize((px, px), Image.LANCZOS).save(path, optimize=True)
        print('ios', name, px)


def android(img):
    sizes = {'mdpi': 48, 'hdpi': 72, 'xhdpi': 96, 'xxhdpi': 144, 'xxxhdpi': 192}
    big = img.convert('RGBA')
    mask = Image.new('L', big.size, 0)
    ImageDraw.Draw(mask).rounded_rectangle((0, 0, big.size[0] - 1, big.size[1] - 1), radius=int(big.size[0] * 0.22), fill=255)
    big.putalpha(mask)
    for density, px in sizes.items():
        path = os.path.join(ROOT, 'android', 'app', 'src', 'main', 'res', 'mipmap-' + density, 'ic_launcher.png')
        big.resize((px, px), Image.LANCZOS).save(path, optimize=True)
        print('android', density, px)


if __name__ == '__main__':
    m = master()
    ios(m)
    android(m)
