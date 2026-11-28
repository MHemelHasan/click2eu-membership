const { test, expect } = require('@playwright/test');
const path = require('path');
const url = 'file:///' + path.resolve(__dirname, 'wizard-visual-harness.html').replace(/\\/g, '/');
const sizes = [[1920,1080],[1440,900],[1366,768],[1280,720],[1024,768],[768,1024],[430,932],[390,844],[375,812],[360,800],[320,568],[844,390]];

test.use({ channel: 'chrome' });
for (const [width,height] of sizes) {
  test(`wizard ${width}x${height}`, async ({ page }) => {
    await page.setViewportSize({ width, height });
    await page.goto(url);
    const dialog = page.locator('.c2eu-wizard-dialog');
    await expect(dialog).toBeVisible();
    if (width === 1440 && height === 900) await page.screenshot({ path:'scratch/visual-evidence/desktop-step1.png', fullPage:true });
    if (width === 390 && height === 844) await page.screenshot({ path:'scratch/visual-evidence/mobile-step1.png', fullPage:true });
    await page.locator('#work .c2eu-chip').first().click();
    await page.locator('.c2eu-wizard-next').click();
    await page.waitForTimeout(250);
    const metrics = await page.evaluate(() => {
      const dialog = document.querySelector('.c2eu-wizard-dialog');
      const body = document.querySelector('.c2eu-wizard-body');
      const footer = document.querySelector('.c2eu-wizard-footer');
      return { viewport:[innerWidth,innerHeight], dialogWidth:dialog.getBoundingClientRect().width, dialogHeight:dialog.getBoundingClientRect().height, bodyClientHeight:body.clientHeight, bodyScrollHeight:body.scrollHeight, footerBottom:footer.getBoundingClientRect().bottom, horizontal:document.documentElement.scrollWidth > innerWidth };
    });
    console.log('METRICS', JSON.stringify(metrics));
    expect(metrics.horizontal).toBe(false);
    expect(metrics.footerBottom).toBeLessThanOrEqual(height);
    if (width >= 1280 && height >= 720) expect(metrics.bodyScrollHeight).toBeLessThanOrEqual(metrics.bodyClientHeight + 1);
    if (width === 1440 && height === 900) {
      await page.screenshot({ path:'scratch/visual-evidence/desktop-step2.png', fullPage:true });
      await page.locator('#categories .c2eu-chip').first().click();
      await page.locator('.c2eu-wizard-next').click();
      await page.waitForTimeout(250);
      await page.screenshot({ path:'scratch/visual-evidence/desktop-step3.png', fullPage:true });
    }
    if (width === 390 && height === 844) {
      await page.screenshot({ path:'scratch/visual-evidence/mobile-step2.png', fullPage:true });
      await page.locator('#categories .c2eu-chip').first().click();
      await page.locator('.c2eu-wizard-next').click();
      await page.waitForTimeout(250);
      await page.screenshot({ path:'scratch/visual-evidence/mobile-step3.png', fullPage:true });
    }
  });
}
