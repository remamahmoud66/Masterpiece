// A grey block in the place of something still loading. `height` is a fixed height, `minHeight` lets the
// content push it taller, `ratio` keeps a shape (a product photo: '4 / 5').
export default function Skeleton({ height, minHeight, ratio, className = '' }) {
  return <div className={('skeleton ' + className).trim()} style={{ height, minHeight, aspectRatio: ratio }}></div>;
}
