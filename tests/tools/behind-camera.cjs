/* What stands behind the camera of a phone that lies on its side.
 *
 * An iPhone keeps CAMERA points for it, at the left and at the right, and tells the rules with
 * env(safe-area-inset-left). No browser of a test knows that number, so `rules` writes it into them.
 * `behind` then names the words, the buttons and the given pictures that begin or end there. A row
 * that slides brings its words out, and a scene that fills the screen may lie there. */
const CAMERA = 62;

const rules = (css, camera) => css.replace(/env\(safe-area-inset-(?:left|right), 0px\)/g, `${camera}px`);

const behind = (page, inside = 'main', pictures = '') => page.evaluate(([camera, inside, pictures]) => {
    const wrong = new Set(), root = document.querySelector(inside), wide = document.documentElement.clientWidth;
    const free = node => {
        if (!node.checkVisibility({ visibilityProperty: true, opacityProperty: true })) return true;
        for (; node && node !== root; node = node.parentElement) {
            const { overflowX, clip, clipPath } = getComputedStyle(node);
            if (/rect|inset/.test(clip + clipPath) || (/auto|scroll/.test(overflowX) && node.scrollWidth > node.clientWidth + 1)) return true;
        }
        return false;
    };
    const check = (name, { left, right, width }) => { if (width > 1 && (left < camera - 1 || right > wide - camera + 1)) wrong.add(`${name.trim().slice(0, 40)}: ${Math.round(left)} to ${Math.round(right)}`); };
    const walk = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    for (let text = walk.nextNode(); text; text = walk.nextNode()) {
        if (!text.data.trim() || text.parentElement.closest('script, style, template, noscript, option') || free(text.parentElement)) continue;
        const range = document.createRange();
        range.selectNodeContents(text);
        check(text.data, range.getBoundingClientRect());
    }
    root.querySelectorAll(`button${pictures && `, ${pictures}`}`).forEach(node => {
        const box = node.getBoundingClientRect();
        if (box.width < wide / 2 && !free(node)) check(node.getAttribute('aria-label') || node.className, box);
    });
    return Array.from(wrong);
}, [CAMERA, inside, pictures]);

module.exports = { CAMERA, rules, behind };
