// Dış CDN kullanılmaz: tarayıcıya giden kütüphaneler public/vendor altına kopyalanır.
const fs = require('fs');
const path = require('path');

const out = path.join(__dirname, 'public/vendor');
const mod = p => path.join(__dirname, 'node_modules', p);
const copy = (from, to) => {
    fs.mkdirSync(path.dirname(path.join(out, to)), { recursive: true });
    fs.copyFileSync(mod(from), path.join(out, to));
};

copy('jquery/dist/jquery.min.js', 'jquery.min.js');
copy('bootstrap/dist/js/bootstrap.bundle.min.js', 'bootstrap.bundle.min.js');
copy('bootstrap4/dist/css/bootstrap.min.css', 'bootstrap4.min.css');
copy('chart.js/dist/chart.umd.js', 'chart.min.js');
copy('jodit/es2021/jodit.min.js', 'jodit/jodit.min.js');
copy('jodit/es2021/jodit.min.css', 'jodit/jodit.min.css');
copy('font-awesome/css/font-awesome.min.css', 'font-awesome/css/font-awesome.min.css');
copy('font-awesome/fonts/fontawesome-webfont.woff2', 'font-awesome/fonts/fontawesome-webfont.woff2');
copy('font-awesome/fonts/fontawesome-webfont.woff', 'font-awesome/fonts/fontawesome-webfont.woff');
copy('@mdi/font/css/materialdesignicons.min.css', 'mdi/css/materialdesignicons.min.css');
copy('@mdi/font/fonts/materialdesignicons-webfont.woff2', 'mdi/fonts/materialdesignicons-webfont.woff2');
copy('@mdi/font/fonts/materialdesignicons-webfont.woff', 'mdi/fonts/materialdesignicons-webfont.woff');

const fonts = [
    ['Nunito', '@fontsource/nunito/files/nunito', [400, 600, 700]],
    ['Saira Semi Condensed', '@fontsource/saira-semi-condensed/files/saira-semi-condensed', [400]],
];
const ranges = {
    'latin-ext': 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
    latin: 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
};
let css = '';
for (const [family, base, weights] of fonts) {
    for (const weight of weights) {
        for (const [subset, range] of Object.entries(ranges)) {
            const file = `${path.basename(base)}-${subset}-${weight}.woff2`;
            copy(`${base}-${subset}-${weight}-normal.woff2`, `fonts/${file}`);
            css += `@font-face{font-family:'${family}';font-style:normal;font-weight:${weight};font-display:swap;src:url(${file}) format('woff2');unicode-range:${range}}\n`;
        }
    }
}
fs.writeFileSync(path.join(out, 'fonts/fonts.css'), css);
