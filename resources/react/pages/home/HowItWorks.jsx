import { t } from '../../lib/api.js';

const STEPS = [
  ['Pick the basket', 'Wicker, metal, wood or a box, in the size you need.'],
  ['Fill it', 'Fresh bakery, coffee, sweets, juices and flowers.'],
  ['Write the card', 'By hand or with AI. It travels as a QR code.'],
  ['We deliver', 'Wrapped by hand, anywhere in Jordan, on your date.'],
];

export default function HowItWorks() {
  return (
    <section className="section section-how">
      <div className="container">
        <div className="how reveal">
          {STEPS.map(([title, text], i) => (
            <div key={title}><b>0{i + 1}</b><h3>{t(title)}</h3><p>{t(text)}</p></div>
          ))}
        </div>
      </div>
    </section>
  );
}
