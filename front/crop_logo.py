"""Generate the Tauri icon master from the clean en-ver-10-logo.png.

The result is pixel-compatible with the Android launcher icon: a white rounded
tile with the AMH logo, inset by 8.33% and with fully transparent corners.
Keeping this geometry identical means the desktop (.exe) and the APK share the
same icon.

After running this script, regenerate the platform assets with:
    npx tauri icon src-tauri/icons/source.png
"""
from PIL import Image, ImageDraw

SRC = 'public/en-ver-10-logo.png'
OUT = 'src-tauri/icons/source.png'

CANVAS = 1024
# Android launcher geometry: 160px tile inside a 192px canvas, radius 16px.
TILE = round(CANVAS * 160 / 192)
OFFSET = (CANVAS - TILE) // 2
RADIUS = round(CANVAS * 16 / 192)
# Logo width relative to the tile, measured on the APK adaptive composition.
CONTENT_RATIO = 327 / 432
TILE_COLOR = (251, 252, 253, 255)

src = Image.open(SRC).convert('RGBA')
print(f'Source: {src.size}')

# Trim the white margins around the logo
w, h = src.size
px = src.load()
min_x, min_y, max_x, max_y = w, h, -1, -1
for y in range(h):
    for x in range(w):
        r, g, b, a = px[x, y]
        if a > 8 and not (r > 245 and g > 245 and b > 245):
            min_x = min(min_x, x)
            min_y = min(min_y, y)
            max_x = max(max_x, x)
            max_y = max(max_y, y)
content = src.crop((min_x, min_y, max_x + 1, max_y + 1))

# Scale the logo to the same ratio as the APK icon and center it on the tile
target_w = round(TILE * CONTENT_RATIO)
scale = target_w / content.width
art = content.resize((target_w, round(content.height * scale)), Image.LANCZOS)

tile = Image.new('RGBA', (TILE, TILE), TILE_COLOR)
tile.paste(art, ((TILE - art.width) // 2, (TILE - art.height) // 2), art)

# Rounded corners, identical to the APK launcher icon
mask = Image.new('L', (TILE, TILE), 0)
ImageDraw.Draw(mask).rounded_rectangle((0, 0, TILE - 1, TILE - 1), radius=RADIUS, fill=255)

icon = Image.new('RGBA', (CANVAS, CANVAS), (0, 0, 0, 0))
icon.paste(tile, (OFFSET, OFFSET), mask)
icon.save(OUT)
print(f'Saved {OUT}: {icon.size}')
