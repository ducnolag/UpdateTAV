// Băng chuyền đầu trang chủ: cuộn bằng CSS scroll-snap (vuốt được trên điện thoại), JS chỉ thêm nút, chấm,
// tự chuyển mỗi 5 giây (dừng khi rê chuột, đang thao tác, tab ẩn, hoặc người dùng bấm tạm dừng / muốn giảm chuyển động).
(function () {
  const slider = document.querySelector('[data-slider]');
  if (!slider) return;
  const track = slider.querySelector('[data-track]');
  const slides = Array.from(track.children);
  const dots = Array.from(slider.querySelectorAll('[data-dot]'));
  const pauseBtn = slider.querySelector('[data-pause]');
  if (slides.length < 2) return;

  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let current = 0;
  let paused = reduce;
  let hold = false;
  let timer = null;

  function go(index) {
    current = (index + slides.length) % slides.length;
    const slide = slides[current];
    const pad = parseFloat(getComputedStyle(track).paddingLeft) || 0;
    track.scrollTo({ left: slide.offsetLeft - track.offsetLeft - pad, behavior: reduce ? 'auto' : 'smooth' });
  }
  function setCurrent(index) {
    current = index;
    dots.forEach((dot, i) => dot.setAttribute('aria-current', i === index ? 'true' : 'false'));
    slides.forEach((slide, i) => {
      // Trang chiếu khuất không nhận tiêu điểm bàn phím
      slide.querySelectorAll('a').forEach((a) => { a.tabIndex = i === index ? 0 : -1; });
    });
  }
  function tick() {
    clearTimeout(timer);
    timer = setTimeout(() => {
      if (!paused && !hold && !document.hidden) go(current + 1);
      tick();
    }, 5000);
  }
  function setPaused(value) {
    paused = value;
    if (!pauseBtn) return;
    pauseBtn.setAttribute('aria-label', paused ? 'Tiếp tục tự chuyển' : 'Tạm dừng tự chuyển');
    pauseBtn.querySelector('use').setAttribute('href', pauseBtn.querySelector('use').getAttribute('href').replace(/#.*$/, paused ? '#play' : '#pause'));
  }

  // Trang chiếu nằm giữa khung là trang hiện tại
  const io = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.intersectionRatio >= 0.6) setCurrent(slides.indexOf(entry.target));
    });
  }, { root: track, threshold: [0.6] });
  slides.forEach((slide) => io.observe(slide));

  slider.querySelector('[data-prev]').addEventListener('click', () => go(current - 1));
  slider.querySelector('[data-next]').addEventListener('click', () => go(current + 1));
  dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));
  if (pauseBtn) pauseBtn.addEventListener('click', () => setPaused(!paused));
  ['mouseenter', 'focusin', 'touchstart'].forEach((type) => slider.addEventListener(type, () => { hold = true; }, { passive: true }));
  ['mouseleave', 'focusout', 'touchend'].forEach((type) => slider.addEventListener(type, () => { hold = false; }, { passive: true }));

  setCurrent(0);
  setPaused(paused);
  tick();
})();
