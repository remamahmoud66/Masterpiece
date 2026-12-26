import { useEffect, useRef, useState } from 'react';
import { Link } from 'react-router';
import { t } from '../../lib/api.js';

/**
 * The cover: the owner's film of the Salla basket (a burgundy ribbon drifting in, a hand lowering a croissant,
 * petals falling) across the whole first screen, muted and looping. Over its lower edge two clear links,
 * "Build your basket" and "Ready-made baskets": no frame, just the words and a clear line under them.
 * In the corner, two small icons: pause/play the film, and the sound. The sound is off when the page opens; turned
 * on, a calm piece of music made for the film (public/audio/hero-music.m4a, as long as one loop of the film)
 * fades in and follows the film: it pauses when the film pauses.
 * Film: supplied by the owner (an iPhone HEVC .mov), re-encoded to H.264 so every browser plays it:
 * public/videos/hero-1080.mp4 (desktop) and hero-720.mp4 (phones), with a still of its first frame as the poster.
 * The film loads once `start` is true (the opening bow has lifted); until then the still is in its place.
 * With reduced motion the still is shown and nothing plays.
 */
export default function Cover({ start: ready }) {
  const videoRef = useRef(null);
  const musicRef = useRef(null);
  const heldRef = useRef(false); // paused on purpose (the button, or reduced motion)
  const [playing, setPlaying] = useState(false);
  const [sound, setSound] = useState(false); // off on arrival, always

  useEffect(() => {
    const video = videoRef.current;
    if (!video || !ready) return;
    video.muted = true; // React does not write the muted attribute; autoplay needs it
    const onPlay = () => setPlaying(true);
    const onPause = () => setPlaying(false);
    video.addEventListener('play', onPlay);
    video.addEventListener('pause', onPause);
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) heldRef.current = true;
    // a browser may refuse to start a film in a background tab: try again whenever the page comes into view
    const start = () => {
      if (!heldRef.current && video.paused && document.visibilityState === 'visible') video.play().catch(() => {});
    };
    start();
    document.addEventListener('visibilitychange', start);
    return () => {
      video.removeEventListener('play', onPlay);
      video.removeEventListener('pause', onPause);
      document.removeEventListener('visibilitychange', start);
    };
  }, [ready]);

  // the music follows the film: it plays only while the film plays and the sound is on (it loops on its own)
  useEffect(() => {
    const music = musicRef.current;
    if (!music) return;
    let fade = 0;
    if (sound && playing) {
      music.volume = 0;
      music.play().catch((e) => {
        if (e.name === 'NotAllowedError') setSound(false);
      });
      fade = window.setInterval(() => {
        // a gentle fade in, about a second
        music.volume = Math.min(0.6, music.volume + 0.04);
        if (music.volume >= 0.6) window.clearInterval(fade);
      }, 70);
    } else {
      music.pause();
    }

    return () => window.clearInterval(fade);
  }, [sound, playing]);

  useEffect(() => () => musicRef.current?.pause(), []); // leaving the page stops the music

  // turning the sound on also resumes a paused film; the music is started inside the click itself (Safari needs that)
  function toggleSound() {
    const video = videoRef.current,
      music = musicRef.current;
    if (sound) {
      setSound(false);
      return;
    }
    setSound(true);
    music.volume = 0;
    music.play().catch((e) => {
      if (e.name === 'NotAllowedError') setSound(false);
    });
    if (video.paused) {
      heldRef.current = false;
      video.play().catch(() => {});
    }
  }

  function togglePlay() {
    const video = videoRef.current;
    if (video.paused) {
      heldRef.current = false;
      video.play().catch(() => {});
    } else {
      heldRef.current = true;
      video.pause();
    }
  }

  const small = typeof window !== 'undefined' && window.matchMedia('(max-width: 760px)').matches;

  return (
    <section className="cover film" id="cover" aria-label={t('Salla')}>
      <video
        ref={videoRef}
        className="film-video"
        src={small ? '/videos/hero-720.mp4' : '/videos/hero-1080.mp4'}
        poster={small ? '/videos/hero-poster-sm.jpg' : '/videos/hero-poster.jpg'}
        muted
        loop
        playsInline
        preload={ready ? 'auto' : 'none'}
        aria-hidden="true"
      />
      <audio ref={musicRef} src="/audio/hero-music.m4a" loop preload="none" />
      <div className="film-shade" aria-hidden="true"></div>

      <h1 className="sr-only">{t('Gift baskets you build yourself')}</h1>
      <div className="film-actions">
        <Link to="/baskets" className="film-link">
          {t('Build your basket')}
        </Link>
        <Link to="/ready-made" className="film-link">
          {t('Ready-made baskets')}
        </Link>
      </div>

      <div className="film-controls">
        <button type="button" onClick={togglePlay} aria-label={playing ? t('Pause') : t('Play')}>
          <i className={'bi ' + (playing ? 'bi-pause-fill' : 'bi-play-fill')} aria-hidden="true"></i>
        </button>
        <button
          type="button"
          onClick={toggleSound}
          aria-label={sound ? t('Sound off') : t('Sound on')}
          aria-pressed={sound}
        >
          <i className={'bi ' + (sound ? 'bi-volume-up' : 'bi-volume-mute')} aria-hidden="true"></i>
        </button>
      </div>
    </section>
  );
}
