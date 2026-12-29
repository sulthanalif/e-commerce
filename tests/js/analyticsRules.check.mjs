// Jalankan: node --experimental-strip-types tests/js/analyticsRules.check.mjs
import assert from 'node:assert/strict';
import { classifyLink, cleanUrl, ctaPosition, hasSecret, lastSegment } from '../../resources/js/lib/analyticsRules.ts';

const page = 'https://jayapc.com/blog/rakit-pc';
const kind = (href) => classifyLink(href, page);

assert.equal(kind('/product/01ABC'), 'product');
assert.equal(kind('https://www.jayapc.com/shop?category=vga'), 'product');
assert.equal(kind('/event/harbolnas'), 'event');
assert.equal(kind('/pc-builder?budget=10'), 'pc_builder');
assert.equal(kind('https://wa.me/628123?text=halo'), 'whatsapp');
assert.equal(kind('https://wa.me/?text=bagikan'), null);
assert.equal(kind('https://api.whatsapp.com/send?phone=628123'), 'whatsapp');
assert.equal(kind('https://toko-lain.com/product/1'), null);
assert.equal(kind('/blog/lain'), null);
assert.equal(kind('mailto:a@b.c'), null);

assert.equal(cleanUrl('https://jayapc.com/order/JP1?pay=1&token=rahasia'), 'https://jayapc.com/order/JP1?pay=1');
assert.equal(cleanUrl('https://jayapc.com/reset-password/rahasia?email=a%40b.c'), 'https://jayapc.com/reset-password');
assert.equal(hasSecret('https://jayapc.com/order/JP1?token=x'), true);
assert.equal(hasSecret('https://jayapc.com/shop?q=ram'), false);

assert.deepEqual([0, 5, 6, 8].map((i) => ctaPosition(i, 9)), ['middle', 'middle', 'bottom', 'bottom']);
assert.equal(lastSegment('/event/harbolnas/', page), 'harbolnas');
console.log('analyticsRules: OK');
