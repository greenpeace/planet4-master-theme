import {test, expect} from '../tools/lib/test-utils.js';
import {publishPostAndVisit, createPostWithFeaturedImage} from '../tools/lib/post.js';
import {searchAndInsertBlock} from '../tools/lib/editor.js';

test.useAdminLoggedIn();

const slides = [
  {
    image: 357,
    focal_points: {},
    header: 'My test Header 1',
    description: 'Testing carousel description 1',
    link_text: 'Read more 1',
    link_url: 'https://google.com',
    link_url_new_tab: false,
  },
  {
    image: 354,
    focal_points: {},
    header: 'My test Header 2',
    description: 'Testing carousel description 2',
    link_text: 'Read more 2',
    link_url: 'https://yahoo.com',
    link_url_new_tab: true,
  },
];

/**
 * Set the Carousel Header block's attributes directly via wp.data,
 * bypassing the block editor UI entirely.
 *
 * @param {{Page}} page       Playwright page object
 * @param {Object} attributes Block attributes to apply (carousel_autoplay, slides, currentImageIndex)
 */
const setCarouselAttributes = async (page, attributes) => {
  await page.evaluate(attrs => {
    const blocks = wp.data.select('core/block-editor').getBlocks();
    const carouselBlock = blocks.find(block => block.name === 'planet4-blocks/carousel-header');

    if (!carouselBlock) {
      throw new Error('Carousel header block not found on the page');
    }

    wp.data.dispatch('core/block-editor').updateBlockAttributes(carouselBlock.clientId, attrs);
  }, attributes);
};

test('Create and check carousel header block', async ({page, admin, editor, requestUtils}) => {
  test.slow();
  await createPostWithFeaturedImage({page, admin, editor}, {title: 'Test Carousel', postType: 'page'});

  // Add block
  await searchAndInsertBlock({editor, page}, 'planet4-blocks/carousel-header');

  const media = await requestUtils.rest({
    path: '/wp/v2/media',
    params: {media_type: 'image', per_page: slides.length},
  });
  expect(media, 'Not enough images in the media library').toHaveLength(slides.length);

  // Resolve each slide's image details (url, alt, srcset) from the attachment record
  const slideAttributes = slides.map((slide, index) => {
    const {id, source_url, alt_text, media_details} = media[index];

    return {
      ...slide,
      image: id,
      image_url: source_url,
      image_alt: alt_text || '',
      image_srcset: Object.values(media_details?.sizes || {})
        .map(size => `${size.source_url} ${size.width}w`)
        .join(','),
    };
  });

  await setCarouselAttributes(page, {
    carousel_autoplay: false,
    slides: slideAttributes,
    currentImageIndex: 0,
  });

  // Publish Page
  await publishPostAndVisit({page, editor});

  // Assertions
  const titles = page.locator('.carousel-captions-wrapper h2');
  const descriptions = page.locator('.carousel-captions-wrapper p');
  const buttons = page.locator('.action-button a');

  for (const [index, slide] of slides.entries()) {
    if (index > 0) {
      await page.locator('button.carousel-control-next').click();
    }

    await expect(titles.nth(index)).toBeVisible();
    await expect(titles.nth(index)).toHaveText(slide.header);
    await expect(descriptions.nth(index)).toHaveText(slide.description);
    await expect(buttons.nth(index)).toBeVisible();
  }
});
