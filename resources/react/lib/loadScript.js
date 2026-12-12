// Loads a library file once, however many scenes ask for it (the hero and the atelier both need Three.js).
const loading = {};

export default function loadScript(src) {
  if (!loading[src]) {
    loading[src] = new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = src;
      s.async = true;
      s.onload = resolve;
      s.onerror = () => {
        delete loading[src];
        reject(new Error('Could not load ' + src));
      };
      document.head.appendChild(s);
    });
  }
  return loading[src];
}
