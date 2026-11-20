import '/utils/include.js';

import './layouts/floating-navigation.js'
import './layouts/header.js';
import './layouts/footer.js';
import './layouts/chatbot.js';
import '/js/content/home/slide.js';
import '/js/content/home/bestseller.js';
import '/js/content/home/feature.js';



fetch('/data/product.json')
    .then(res => res.json())
    .then(data => localStorage.setItem('products_data', JSON.stringify(data)));