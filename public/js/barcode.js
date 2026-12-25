'use strict';

/**
 * The reservation code as a Code 39 barcode. A cheap USB scanner types it into the
 * code box of the pharmacy exactly like a keyboard, so nothing else is needed.
 * Each character: 5 bars and 4 spaces, "1" = wide.
 */
const CODE39 = {
    0: '000110100', 1: '100100001', 2: '001100001', 3: '101100000', 4: '000110001', 5: '100110000', 6: '001110000', 7: '000100101', 8: '100100100', 9: '001100100',
    A: '100001001', B: '001001001', C: '101001000', D: '000011001', E: '100011000', F: '001011000', G: '000001101', H: '100001100', I: '001001100', J: '000011100',
    K: '100000011', L: '001000011', M: '101000010', N: '000010011', O: '100010010', P: '001010010', Q: '000000111', R: '100000110', S: '001000110', T: '000010110',
    U: '110000001', V: '011000001', W: '111000000', X: '010010001', Y: '110010000', Z: '011010000', '*': '010010100',
};

function barcode(code) {
    const NS = 'http://www.w3.org/2000/svg';
    let x = 10;                                       // quiet zone
    let path = '';
    for (const letter of `*${code}*`) {
        [...CODE39[letter]].forEach((wide, i) => {
            const width = wide === '1' ? 2.5 : 1;
            if (i % 2 === 0) path += `M${x} 0h${width}v40h-${width}z`;
            x += width;
        });
        x += 1;                                       // gap between characters
    }
    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${x + 9} 40`);
    svg.setAttribute('preserveAspectRatio', 'none');
    svg.setAttribute('aria-hidden', 'true');
    const bars = document.createElementNS(NS, 'path');
    bars.setAttribute('d', path);
    svg.append(bars);
    return svg;
}
