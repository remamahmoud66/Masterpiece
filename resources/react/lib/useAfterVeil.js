import { useEffect, useState } from 'react';

// False while the opening veil (the bow, maison.css "maison-veil") is on the screen, true once it has lifted.
// The home page starts its film and draws its lower sections after it: done together, they froze the bow while it
// was being tied (QA row 178). A link to a part of the page (#atelier) needs every section at once, so it never waits.
export default function useAfterVeil() {
  const [lifted, setLifted] = useState(() => window.location.hash !== '');

  useEffect(() => {
    if (lifted) return;
    const done = () => setLifted(true);
    let failSafe;
    // one step later: moving between pages, Layout adds its veil just after the page is drawn
    const look = setTimeout(() => {
      const veil = [...document.querySelectorAll('.maison-veil')].at(-1);
      const lift = veil?.getAnimations?.().find((animation) => animation.animationName === 'veil-lift');
      if (!lift || lift.playState === 'finished') return done(); // no veil: reduced motion, or already gone
      lift.finished.then(done, done);
      failSafe = setTimeout(done, 3000); // the page is never left half drawn
    }, 0);

    return () => {
      clearTimeout(look);
      clearTimeout(failSafe);
    };
  }, [lifted]);

  return lifted;
}
