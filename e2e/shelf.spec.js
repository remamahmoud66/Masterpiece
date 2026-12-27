import { test, expect } from '@playwright/test';

// The back of the turning cards on the home page. The demo gifts are short, so every gift is given 12 things here:
// the last line ("+ 7 more") was cut in half, and no test saw it because no demo gift was long enough to have it.
const sizes = [
  [1440, 820],
  [1280, 600],
  [375, 667],
  [320, 568],
];

for (const lang of ['en', 'ar']) {
  test(`the back of a card is never cut, and "+ n more" counts right (${lang})`, async ({ page }) => {
    test.slow(); // four sizes, one after the other, on a small machine
    await page.route('**/api/home*', async (route) => {
      const response = await route.fetch();
      const data = await response.json();
      for (const set of data.ready_made)
        set.items = Array.from({ length: 12 }, (_, i) => ({
          ...set.items[0],
          name: i % 2 ? 'Cup' : 'Chocolate-coated coffee beans in a very long box',
          quantity: 3,
        }));
      await route.fulfill({ response, json: data });
    });

    for (const [width, height] of sizes) {
      await page.setViewportSize({ width, height });
      await page.goto('/?lang=' + lang);
      await expect(page.locator('.flip-list .more').first()).toBeAttached();
      await page.evaluate(() => document.fonts.ready);

      const lists = await page.locator('.flip-list').evaluateAll((all) =>
        all.map((list) => {
          const more = list.querySelector('.more');
          return {
            total: list.children.length - 1 + Number(more.textContent.match(/\d+/)[0]),
            cut: more.offsetTop + more.offsetHeight > list.offsetTop + list.clientHeight + 1,
            tooWide: [...list.querySelectorAll('li > *')].some(
              (el) =>
                el.offsetLeft < list.offsetLeft - 1 ||
                el.offsetLeft + el.offsetWidth > list.offsetLeft + list.clientWidth + 1,
            ),
          };
        }),
      );
      expect(lists.length).toBeGreaterThan(0);
      for (const list of lists) expect(list, `${width}x${height}`).toEqual({ total: 12, cut: false, tooWide: false });
    }
  });
}
