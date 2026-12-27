/* Words that stand on a picture. Scenes and faces are light or dark, so a test puts a white picture behind the words. */
const assert = require('node:assert/strict');

const WHITE = '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720"><rect width="1280" height="720" fill="#fff"/></svg>';

/** Words that a reader cannot make out on the picture behind them: a contrast below 4.5, or below 3 for large letters. */
async function faint(page, words) {
    const places = () => page.evaluate(words => Array.from(document.querySelectorAll(words)).filter(node => node.checkVisibility({ visibilityProperty: true, opacityProperty: true }) && node.textContent.trim()).flatMap(node => {
        const range = document.createRange(), style = getComputedStyle(node), own = node.getBoundingClientRect();
        range.selectNodeContents(node);
        return Array.from(node.matches('b') ? [own] : range.getClientRects()).filter(box => box.width > 2 && box.top > 66 && box.bottom < innerHeight && box.left >= 0 && box.left < innerWidth).map(box => ({
            text: node.textContent.trim().slice(0, 40), color: style.color.match(/\d+/g).slice(0, 3).map(Number), large: parseFloat(style.fontSize) >= 24,
            x: box.left, y: box.top + box.height * 0.2, height: box.height * 0.64, // The ink of the letters.
            width: Math.min(box.right, style.overflow === 'hidden' ? own.right : box.right, innerWidth) - box.left // A long name ends with 3 dots.
        }));
    }), words);
    // The theme gives a link its color with !important.
    const hidden = await page.addStyleTag({ content: `:is(${words}), :is(${words}) * { -webkit-text-fill-color: transparent !important; text-decoration-color: transparent !important; }` });
    let boxes, file;
    for (let turn = 0, still = false; turn < 20 && !still; turn++) { // The words can move while the browser takes the picture.
        boxes = await places();
        file = (await page.screenshot({ scale: 'css' })).toString('base64');
        still = JSON.stringify(await places()) === JSON.stringify(boxes);
    }
    await hidden.evaluate(node => node.remove());
    assert.ok(boxes.length, `${words} are on the screen`);
    return page.evaluate(async ([file, boxes]) => {
        const image = new Image();
        image.src = `data:image/png;base64,${file}`;
        await image.decode();
        const pen = Object.assign(document.createElement('canvas'), { width: image.width, height: image.height }).getContext('2d');
        pen.drawImage(image, 0, 0);
        const light = color => color.map(one => one / 255 <= 0.04045 ? one / 255 / 12.92 : ((one / 255 + 0.055) / 1.055) ** 2.4).reduce((sum, one, at) => sum + one * [0.2126, 0.7152, 0.0722][at], 0);
        return boxes.flatMap(box => {
            const { data } = pen.getImageData(box.x, box.y, Math.ceil(box.width), Math.ceil(box.height)), ink = light(box.color);
            let ground = 0;
            for (let at = 0; at < data.length; at += 4) ground += light([data[at], data[at + 1], data[at + 2]]) * 4 / data.length;
            const contrast = (Math.max(ink, ground) + 0.05) / (Math.min(ink, ground) + 0.05);
            return contrast < (box.large ? 3 : 4.5) ? [`"${box.text}" has a contrast of ${contrast.toFixed(1)}`] : [];
        });
    }, [file, boxes]);
}

module.exports = { WHITE, faint };
