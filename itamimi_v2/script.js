document.addEventListener('DOMContentLoaded', () => {
  const productGrid = document.getElementById('product-grid');
  const backToTop = document.getElementById('backToTop');
  const searchInput = document.querySelector('.search-bar input');
  const searchButton = document.querySelector('.search-bar button');

  let allProducts = []; // store products for searching

  // Load products from API
  fetch('api.php?action=getProducts')
    .then(res => res.json())
    .then(data => {
      allProducts = data;
      renderProducts(allProducts);
    });

  // Render product cards
  function renderProducts(products) {
    productGrid.innerHTML = '';
    if (products.length === 0) {
      productGrid.innerHTML = '<p>No products found.</p>';
      return;
    }

    products.forEach(product => {
      const card = document.createElement('div');
      card.classList.add('product-card');

      card.innerHTML = `
        <a href="product.php?id=${product.id}" class="product-link">
          <img src="${product.image}" alt="${product.name}">
          <h3>${product.name}</h3>
        </a>
        <p>Price: $${product.price}</p>
        <p>${product.stock === "in" ? 'In Stock' : 'Out of Stock'}</p>
      `;

      productGrid.appendChild(card);
    });
  }

  // Search handler
  function handleSearch() {
    const query = searchInput.value.toLowerCase().trim();
    const filtered = allProducts.filter(product =>
      product.name.toLowerCase().includes(query) ||
      (product.details && product.details.toLowerCase().includes(query))
    );
    renderProducts(filtered);
  }

  // Search on button click
  searchButton.addEventListener('click', handleSearch);

  // Search on Enter key
  searchInput.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') handleSearch();
  });

  // Back to top button
  backToTop.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
});
