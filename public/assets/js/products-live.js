/* Products page: live search (Fetch + JSON API), async add-to-cart and async admin delete.
   Without JavaScript the same page still works through normal GET/POST forms. */
(() => {
  const grid = document.querySelector('#product-grid');
  if (!grid) return;
  const search = document.querySelector('#product-search');
  const category = document.querySelector('#category-filter');
  const count = document.querySelector('#product-count');
  const status = document.querySelector('#async-status');
  const isAdmin = grid.dataset.admin === '1';
  const { api, escapeHtml: esc, csrf, url } = window.Grocery;

  const EMOJI = { Fruits: '🍎', Vegetables: '🥦', Dairy: '🥛', Bakery: '🍞', Grains: '🌾',
                  Pantry: '🧂', Beverages: '🥤', Meat: '🍗', Household: '🧴' };
  const money = (n) => `${Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 })} RWF`;
  const PHOTO = { Fruits: 'https://images.unsplash.com/photo-1619566636858-adf3ef46400b?w=700&q=85', Vegetables: 'https://images.unsplash.com/photo-1540420773420-3366772f4999?w=700&q=85', Dairy: 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=700&q=85', Bakery: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=700&q=85', Grains: 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=700&q=85', Pantry: 'https://images.unsplash.com/photo-1542838132-92c53300491e?w=700&q=85', Beverages: 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=700&q=85', Meat: 'https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?w=700&q=85', Household: 'https://images.unsplash.com/photo-1585421514738-01798e348b17?w=700&q=85' };
  const productPhoto = (p) => p.image_path ? (p.image_path.startsWith('https://') ? p.image_path : url('/' + p.image_path)) : (PHOTO[p.category] || PHOTO.Pantry);
  const say = (text, isError = false) => {
    status.textContent = text;
    status.classList.toggle('error', isError);
  };

  function cardHtml(p) {
    const stock = Number(p.stock);
    const cls = stock === 0 ? 'out' : stock < 10 ? 'low' : 'ok';
    const label = stock === 0 ? 'Out of stock' : stock < 10 ? `Only ${stock} left` : `In stock (${stock})`;
    const actions = isAdmin
      ? `<a class="button-ghost" href="${url('/product-form.php')}?id=${p.product_id}">Edit</a>
         <form method="post" action="${url('/product-delete.php')}" data-confirm="Delete this product?" class="inline">
           <input type="hidden" name="_csrf" value="${esc(csrf())}">
           <input type="hidden" name="id" value="${p.product_id}">
           <button class="button-danger js-delete-product" data-id="${p.product_id}">Delete</button>
         </form>`
      : `<form method="post" action="${url('/cart-add.php')}" class="inline">
           <input type="hidden" name="_csrf" value="${esc(csrf())}">
           <input type="hidden" name="product_id" value="${p.product_id}">
           <input type="hidden" name="quantity" value="1">
           <button class="button js-add-cart" data-id="${p.product_id}" ${stock === 0 ? 'disabled' : ''}>Add to cart</button>
         </form>`;
    return `<article class="card product-card" data-id="${p.product_id}">
      <a class="product-photo" href="${url('/product-show.php')}?id=${p.product_id}"><img src="${esc(productPhoto(p))}" alt="${esc(p.name)}" loading="lazy"></a>
      <span class="eyebrow">${esc(p.category)}</span>
      <h2><a href="${url('/product-show.php')}?id=${p.product_id}">${esc(p.name)}</a></h2>
      <p class="price">${esc(money(p.price))} <span class="muted">/ ${esc(p.unit)}</span></p>
      <p class="stock ${cls}">${label}</p>
      <div class="card-actions">${actions}</div>
    </article>`;
  }

  let timer;
  async function load() {
    const params = new URLSearchParams({ q: search.value.trim(), category: category.value });
    try {
      const { products } = await api(`/api/products?${params}`);
      grid.innerHTML = products.map(cardHtml).join('') || '<p>No products match your search.</p>';
      count.textContent = products.length;
      say('');
    } catch (e) {
      say(e.message, true);
    }
  }

  search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
  category.addEventListener('change', load);
  // JS handles filtering live, so the Filter button's normal submit is only the fallback.
  document.querySelector('#product-filter').addEventListener('submit', (e) => { e.preventDefault(); load(); });

  grid.addEventListener('click', async (event) => {
    const addBtn = event.target.closest('.js-add-cart');
    if (addBtn) {
      event.preventDefault();
      addBtn.disabled = true;
      try {
        const data = await api('/api/cart/add', {
          method: 'POST',
          body: JSON.stringify({ product_id: Number(addBtn.dataset.id), quantity: 1 }),
        });
        document.querySelector('#cart-count').textContent = data.cart_count;
        say('Added to your cart.');
      } catch (e) {
        say(e.message, true);
      } finally {
        addBtn.disabled = false;
      }
      return;
    }

    const delBtn = event.target.closest('.js-delete-product');
    if (delBtn) {
      event.preventDefault();
      if (!window.confirm('Delete this product?')) return;
      delBtn.disabled = true;
      try {
        await api('/api/products/delete', { method: 'POST', body: JSON.stringify({ id: Number(delBtn.dataset.id) }) });
        delBtn.closest('.product-card').remove();
        count.textContent = grid.querySelectorAll('.product-card').length;
        say('Product deleted.');
      } catch (e) {
        delBtn.disabled = false;
        say(e.message, true);
      }
    }
  });
})();
