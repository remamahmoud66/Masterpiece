import { useEffect, useRef, useState } from 'react';
import { Link, useParams } from 'react-router';
import CardArt from '../cards/CardArt.jsx';
import Logo from '../components/Logo.jsx';
import NotFound from './NotFound.jsx';
import { api, t } from '../lib/api.js';
import { clock } from '../lib/format.js';
import useBodyClass from '../lib/useBodyClass.js';
import usePageStyle from '../lib/usePageStyle.js';
import Skeleton from '../components/Skeleton.jsx';

const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const COLOURS = ['#9b4433', '#c9b9a6', '#1c1b1a', '#e4ddd3', '#b88a5a'];
const BARS = [
  30, 55, 80, 45, 95, 60, 35, 70, 90, 50, 40, 75, 100, 65, 45, 85, 55, 30, 70, 95, 60, 40, 80, 50, 35, 65, 45, 25,
];
const CHIPS = ['Thank you so much', 'You made my morning', 'I love it', 'This means a lot'];

// 26 pieces of confetti that fly out of the box, each in its own direction (made once)
const CONFETTI = Array.from({ length: 26 }, (_, i) => {
  const angle = ((-160 + Math.random() * 140) * Math.PI) / 180;
  const distance = 140 + Math.random() * 260;
  return {
    '--dx': Math.cos(angle) * distance + 'px',
    '--dy': Math.sin(angle) * distance + 'px',
    '--rot': Math.random() * 720 - 360 + 'deg',
    '--d': Math.random() * 0.25 + 's',
    background: COLOURS[i % COLOURS.length],
    ...(i % 3 === 0 ? { borderRadius: '50%', width: 5, height: 5 } : {}),
  };
});

// The voice message: a round play button, bars that fill as it plays, and the time.
function Voice({ src, sender, playRef }) {
  const audio = useRef(null);
  const [state, setState] = useState('paused'); // paused · playing · ended
  const [time, setTime] = useState(0);
  const [progress, setProgress] = useState(0);

  // the page asks to play it once the card is out of the box (a browser may want a tap first: the button is there)
  useEffect(() => {
    playRef.current = () => audio.current?.play().catch(() => {});
  }, []);

  const icon = { paused: 'bi-play-fill', playing: 'bi-pause-fill', ended: 'bi-arrow-counterclockwise' }[state];

  return (
    <div
      className={'ub-voice ub-after' + (state === 'playing' ? ' playing' : '')}
      style={{ '--progress': progress + '%' }}
    >
      <button
        type="button"
        className="ub-play"
        aria-label={t('Play the voice message')}
        onClick={() => (audio.current.paused ? audio.current.play() : audio.current.pause())}
      >
        <i className={'bi ' + icon}></i>
      </button>
      <div className="ub-voice-text">
        <b>{sender ? t(':name recorded this for you', { name: sender }) : t('A voice message for you')}</b>
        <div className="ub-bars" aria-hidden="true">
          {BARS.map((h, i) => (
            <i key={i} style={{ '--h': h + '%', '--i': i }}></i>
          ))}
        </div>
      </div>
      <span className="ub-time">{clock(time)}</span>
      <audio
        ref={audio}
        src={src}
        preload="auto"
        onPlay={() => setState('playing')}
        onPause={(e) => !e.target.ended && setState('paused')}
        onEnded={() => setState('ended')}
        onTimeUpdate={(e) => {
          setTime(e.target.currentTime);
          setProgress(e.target.duration ? (e.target.currentTime / e.target.duration) * 100 : 0);
        }}
      />
    </div>
  );
}

// "Say thank you": a few words back; the sender gets them by e-mail. It can be sent once.
function Reply({ card }) {
  const [message, setMessage] = useState('');
  const [name, setName] = useState('');
  const [error, setError] = useState('');
  const [sending, setSending] = useState(false);
  const [sent, setSent] = useState(false);
  const textRef = useRef(null);

  if (card.reply) {
    return (
      <div className="ub-sent">
        <i className="bi bi-heart-fill"></i>
        <div>
          <b>{t('You already said thank you')}</b>
          <p>
            <bdi>“{card.reply}”</bdi>
          </p>
        </div>
      </div>
    );
  }
  if (sent) {
    return (
      <div className="ub-sent">
        <i className="bi bi-heart-fill"></i>
        <div>
          <b>{t('Your thank-you is on its way.')}</b>
          <p>{t('That will make their day.')}</p>
        </div>
      </div>
    );
  }

  async function send(e) {
    e.preventDefault();
    setError('');
    if (message.trim().length < 2) return setError(t('Write a few words first.'));
    setSending(true);
    try {
      await api('POST', '/api/card/' + card.token + '/thanks', {
        reply_message: message.trim(),
        reply_name: name.trim(),
      });
      setSent(true);
    } catch (err) {
      setError(err.message || t('Something went wrong. Please try again.'));
      setSending(false);
    }
  }

  return (
    <>
      <h2>{t('Say thank you')}</h2>
      <p className="muted">
        {card.sender_name
          ? t(':name will get your words by email.', { name: card.sender_name })
          : t('They will get your words by email.')}
      </p>
      <div className="ub-chips">
        {CHIPS.map((chip) => (
          <button
            key={chip}
            type="button"
            onClick={() => {
              setMessage(t(chip));
              textRef.current.focus();
            }}
          >
            {t(chip)}
          </button>
        ))}
      </div>
      <form onSubmit={send} noValidate>
        <textarea
          ref={textRef}
          className="textarea"
          value={message}
          onChange={(e) => setMessage(e.target.value)}
          aria-label={t('Write a few words back…')}
          maxLength={500}
          rows={3}
          placeholder={t('Write a few words back…')}
          required
        />
        <div className="ub-reply-row">
          <input
            className="input"
            value={name}
            onChange={(e) => setName(e.target.value)}
            aria-label={t('Your name')}
            maxLength={80}
            placeholder={t('Your name')}
            autoComplete="given-name"
          />
          <button className="btn btn-accent" type="submit" disabled={sending}>
            <i className="bi bi-send"></i> {t('Send')}
          </button>
        </div>
        {error && (
          <p className="error" role="alert">
            {error}
          </p>
        )}
      </form>
    </>
  );
}

/**
 * The page a QR code on the wrapping opens (no login). A wrapped box: a tap lifts the lid, confetti flies,
 * the card rises out and comes to the front; then the voice message plays and they can say thank you.
 */
export default function CardOpen() {
  usePageStyle('unbox');
  useBodyClass('unbox-page');
  const { token } = useParams();
  const [card, setCard] = useState(null);
  const [missing, setMissing] = useState(false);
  const [stage, setStage] = useState(0); // 0 closed · 1 lid off · 2 card rising · 3 card in front, the rest shows
  const playVoice = useRef(null);

  useEffect(() => {
    api('GET', '/api/pages/card/' + encodeURIComponent(token))
      .then(setCard)
      .catch(() => setMissing(true));
  }, [token]);

  function open() {
    if (stage) return;
    setStage(1);
    setTimeout(() => setStage(2), reduceMotion ? 0 : 650);
    setTimeout(() => setStage(3), reduceMotion ? 0 : 1500);
    setTimeout(() => playVoice.current?.(), reduceMotion ? 0 : 1700);
  }

  if (missing) return <NotFound />;
  if (!card)
    return (
      <main className="unbox">
        <Skeleton height={420} />
      </main>
    );

  const classes = ['unbox', stage >= 1 && 's1', stage >= 2 && 's2', stage >= 3 && 's3'].filter(Boolean).join(' ');

  return (
    <main className={classes}>
      <title>{t('A gift for you') + ' · ' + t('Salla')}</title>
      <meta name="robots" content="noindex" />

      <header className="ub-intro">
        <span className="eyebrow">{t('A gift for you')}</span>
        <h1>
          {card.sender_name ? t('From :name, with love', { name: card.sender_name }) : t('Someone sent you a gift')}
        </h1>
        <p>
          {t('Tap the box to open it')}
          {card.voice && (
            <>
              {' '}
              · <i className="bi bi-volume-up"></i> {t('turn your sound on')}
            </>
          )}
        </p>
      </header>

      <div
        className="ub-scene"
        role="button"
        tabIndex={0}
        aria-label={t('Open the gift')}
        onClick={open}
        onKeyDown={(e) => {
          if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            open();
          }
        }}
      >
        <div className="ub-glow"></div>
        <div className="ub-card">
          <div className="paper">
            {card.design ? (
              <CardArt design={card.design} message={card.message} sender={card.sender_name} />
            ) : (
              <>
                <img src={card.image} alt="" />
                <div className="message" style={{ color: card.ink }}>
                  <bdi>{card.message}</bdi>
                  {card.sender_name && <span className="from">— {card.sender_name}</span>}
                </div>
              </>
            )}
            {card.drawing && <img className="draw" src={card.drawing} alt="" />}
          </div>
        </div>
        <div className="ub-box">
          <div className="ub-body">
            <span className="ub-ribbon-v"></span>
            <span className="ub-tag">{t('For you')}</span>
          </div>
          <div className="ub-lid">
            <span className="ub-ribbon-v"></span>
            <svg
              className="ub-bow"
              viewBox="-86 -10 172 132"
              fill="none"
              stroke="currentColor"
              strokeWidth="7"
              strokeLinecap="round"
              strokeLinejoin="round"
              aria-hidden="true"
            >
              <path
                d="M0 40 C -30 -12, -98 -8, -80 31 C -67 59, -26 51, 0 40 C 26 51, 67 59, 80 31 C 98 -8, 30 -12, 0 40 Z"
                fill="#f7f7f5"
              />
              <path d="M-2 44 C -10 72, -27 97, -46 118 M2 44 C 10 72, 27 97, 46 118" />
              <circle cx="0" cy="40" r="10" fill="currentColor" stroke="none" />
            </svg>
          </div>
        </div>
        <div className="ub-confetti" aria-hidden="true">
          {CONFETTI.map((style, i) => (
            <i key={i} style={style}></i>
          ))}
        </div>
      </div>

      {card.voice && <Voice src={card.voice} sender={card.sender_name} playRef={playVoice} />}

      <section className="ub-reply ub-after">
        <Reply card={card} />
      </section>

      <footer className="ub-after ub-brand">
        <Logo />
        <span>{t('Wrapped with care by Salla')}</span> ·{' '}
        <Link className="link" to="/">
          {t('Send a gift back')}
        </Link>
      </footer>
    </main>
  );
}
