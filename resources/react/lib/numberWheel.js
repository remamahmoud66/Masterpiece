// A browser changes the number in a focused number field when the mouse wheel turns over it, so scrolling down a form
// after typing a stock or a price quietly saved another one. Leaving the field first lets the wheel scroll the page.
export function keepNumbersOnScroll() {
  document.addEventListener(
    'wheel',
    (event) => {
      const field = document.activeElement;
      if (field?.type === 'number' && field === event.target) field.blur();
    },
    { capture: true, passive: true },
  );
}
