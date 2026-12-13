// Tabs of the "Get Started" section.
document.querySelectorAll('.tab-trigger').forEach(trigger => {
  trigger.addEventListener('click', () => {
    document.querySelectorAll('.tab-trigger, .tab-content').forEach(element => {
      element.classList.remove('active');
    });

    trigger.classList.add('active');
    document.getElementById(trigger.dataset.tab).classList.add('active');
  });
});
