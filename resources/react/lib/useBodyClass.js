import { useEffect } from 'react';

// Some page styles hang on a class of <body> (e.g. "home-page").
export default function useBodyClass(name) {
  useEffect(() => {
    document.body.classList.add(name);
    return () => document.body.classList.remove(name);
  }, [name]);
}
