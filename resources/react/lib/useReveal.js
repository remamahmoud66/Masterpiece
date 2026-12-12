import { useEffect } from 'react';

// Sections with class "reveal" fade in when they scroll into view (maison.css draws the fade).
// Runs again whenever `ready` changes, so sections drawn after the data arrives are found too.
export default function useReveal(ready) {
  useEffect(() => {
    const items = document.querySelectorAll('.reveal:not(.in)');
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('in');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12 },
    );
    items.forEach((el) => observer.observe(el));
    return () => observer.disconnect();
  }, [ready]);
}
