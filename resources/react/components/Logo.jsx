// The house mark: one ribbon tied into a bow. Drawn in currentColor, so it follows the text colour.
export default function Logo() {
  return (
    <svg
      className="logo-bow"
      viewBox="-86 -10 172 132"
      aria-hidden="true"
      fill="none"
      stroke="currentColor"
      strokeWidth="6"
      strokeLinecap="round"
      strokeLinejoin="round"
    >
      <path d="M0 40 C -30 -12, -98 -8, -80 31 C -67 59, -26 51, 0 40 C 26 51, 67 59, 80 31 C 98 -8, 30 -12, 0 40 Z" />
      <path d="M-2 44 C -10 72, -27 97, -46 118 M2 44 C 10 72, 27 97, 46 118" />
      <circle cx="0" cy="40" r="9" fill="currentColor" stroke="none" />
    </svg>
  );
}
