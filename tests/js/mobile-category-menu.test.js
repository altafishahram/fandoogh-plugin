import { beforeAll, describe, expect, it } from 'vitest';

describe('mobile category menu', () => {
  let root;
  let level;
  let back;

  beforeAll(async () => {
    const tree = [
      {
        id: '10',
        label: 'دسته اصلی',
        image: 'https://example.test/category.jpg',
        children: [
          {
            id: '11',
            label: 'زیر دسته',
            url: 'https://example.test/category/child',
          },
        ],
      },
      {
        id: '20',
        label: 'دسته مستقل',
        url: 'https://example.test/category/standalone',
      },
    ];

    document.body.innerHTML = `
      <nav data-fa-mobile-nav data-home-label="خانه">
        <header>
          <button class="fa-mobile-nav-back" type="button" hidden>بازگشت</button>
          <p class="fa-mobile-nav-crumb">خانه</p>
        </header>
        <script type="application/json" class="fa-mobile-nav-tree-data"></script>
        <ul class="fa-mobile-nav-level" data-level="root"></ul>
      </nav>`;

    root = document.querySelector('[data-fa-mobile-nav]');
    root.querySelector('.fa-mobile-nav-tree-data').textContent = JSON.stringify(tree);

    await import('../../modules/mega-menu/Assets/js/mobile-category-menu.js');
    document.dispatchEvent(new Event('DOMContentLoaded'));

    level = root.querySelector('.fa-mobile-nav-level');
    back = root.querySelector('.fa-mobile-nav-back');
  });

  it('renders only the current level and opens children on demand', () => {
    expect(level.children).toHaveLength(2);
    expect(root.querySelectorAll('.fa-mobile-nav-level')).toHaveLength(1);
    expect(level.querySelector('img').loading).toBe('lazy');
    expect(level.querySelector('li').querySelectorAll('span')).toHaveLength(2);
    expect(level.querySelector('li').querySelector('.fa-mobile-nav-item-content')).toBeNull();
    expect(level.querySelector('li').querySelector('.fa-mobile-nav-image-wrap')).toBeNull();

    level.querySelector('[data-target="10"]').click();

    expect(level.children).toHaveLength(1);
    expect(level.querySelector('a').getAttribute('href')).toBe('https://example.test/category/child');
    expect(back.hidden).toBe(false);
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه > دسته اصلی');
  });

  it('returns to the previous level', () => {
    back.click();

    expect(level.children).toHaveLength(2);
    expect(level.dataset.level).toBe('root');
    expect(back.hidden).toBe(true);
    expect(root.querySelector('.fa-mobile-nav-crumb').textContent).toBe('خانه');
  });
});
