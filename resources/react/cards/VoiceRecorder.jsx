import { useEffect, useRef, useState } from 'react';
import Modal from '../components/Modal.jsx';
import { t } from '../lib/api.js';
import { clock } from '../lib/format.js';
import { useCart } from '../context/CartContext.jsx';
import { useToast } from '../context/ToastContext.jsx';

const MAX = 60; // seconds

// the best recording format this browser supports
function pickType() {
  const types = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg;codecs=opus'];
  return types.find((type) => window.MediaRecorder && MediaRecorder.isTypeSupported(type)) || '';
}

/**
 * Voice message: up to 60 seconds, played when the recipient opens the card.
 * MediaRecorder records, a Web Audio analyser draws the live waveform, the customer listens back,
 * then POST /api/cart/voice (a FormData with the audio file).
 * Everything that records (microphone, analyser, timer) stops when the dialog closes.
 */
export default function VoiceRecorder({ onClose }) {
  const { change } = useCart();
  const toast = useToast();
  const [recording, setRecording] = useState(false);
  const [seconds, setSeconds] = useState(0);
  const [blob, setBlob] = useState(null);
  const [audioUrl, setAudioUrl] = useState(null);
  const [saving, setSaving] = useState(false);
  const canvasRef = useRef(null);
  const rec = useRef({}); // stream, recorder, audio context, timer, frame: the live parts, outside React's state

  function idleWave() {
    const ctx = canvasRef.current?.getContext('2d');
    if (!ctx) return;
    ctx.clearRect(0, 0, 560, 120);
    ctx.fillStyle = '#e9e0d6';
    for (let i = 0; i < 56; i++) ctx.fillRect(i * 10 + 3, 58, 4, 4);
  }

  function stopAll() {
    const r = rec.current;
    clearInterval(r.timer);
    cancelAnimationFrame(r.frame);
    if (r.recorder && r.recorder.state !== 'inactive') r.recorder.stop();
    r.stream?.getTracks().forEach((track) => track.stop());
    r.audio?.close();
    rec.current = { recorder: r.recorder };
    setRecording(false);
  }

  useEffect(() => {
    idleWave();
    return () => stopAll();
  }, []);

  // the listen-back link is freed when it is replaced or the dialog closes
  useEffect(() => () => audioUrl && URL.revokeObjectURL(audioUrl), [audioUrl]);

  async function start() {
    let stream;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
    } catch {
      toast(t('Please allow the microphone to record your voice.'), 'error');
      return;
    }
    const chunks = [];
    const type = pickType();
    const recorder = new MediaRecorder(stream, type ? { mimeType: type, audioBitsPerSecond: 48000 } : undefined);
    recorder.ondataavailable = (e) => e.data.size && chunks.push(e.data);
    recorder.onstop = () => {
      const recorded = new Blob(chunks, { type: recorder.mimeType || 'audio/webm' });
      setBlob(recorded);
      setAudioUrl(URL.createObjectURL(recorded));
      idleWave();
    };
    recorder.start(250);

    // the live waveform
    const audio = new (window.AudioContext || window.webkitAudioContext)();
    const analyser = audio.createAnalyser();
    analyser.fftSize = 256;
    audio.createMediaStreamSource(stream).connect(analyser);
    const data = new Uint8Array(analyser.frequencyBinCount);
    const ctx = canvasRef.current.getContext('2d');
    const draw = () => {
      analyser.getByteTimeDomainData(data);
      ctx.clearRect(0, 0, 560, 120);
      for (let i = 0; i < 56; i++) {
        const v = Math.abs(data[Math.floor((i * data.length) / 56)] - 128) / 128;
        const h = Math.max(4, v * 220);
        ctx.fillStyle = i % 2 ? '#c8653f' : '#b8532f';
        ctx.fillRect(i * 10 + 3, 60 - h / 2, 4, h);
      }
      rec.current.frame = requestAnimationFrame(draw);
    };
    draw();

    const started = Date.now();
    const timer = setInterval(() => {
      const sec = (Date.now() - started) / 1000;
      setSeconds(sec);
      if (sec >= MAX) stopAll();
    }, 200);

    rec.current = { stream, recorder, audio, timer, frame: rec.current.frame };
    setBlob(null);
    setSeconds(0);
    setRecording(true);
  }

  async function save() {
    setSaving(true);
    const ext = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
    const form = new FormData();
    form.append('voice', blob, 'voice.' + ext);
    try {
      await change('POST', '/api/cart/voice', form);
      toast(t('Your voice was added to the card'));
      onClose();
    } catch (err) {
      toast.error(err);
      setSaving(false);
    }
  }

  return (
    <Modal onClose={onClose} size="sm" labelledBy="voice-title">
      <div className="voice-rec">
        <span className="eyebrow">{t('Voice message')}</span>
        <h2 id="voice-title" className="title">
          {t('Say it')} <span className="it">{t('in your voice')}</span>
        </h2>
        <p className="muted">{t('Up to 60 seconds. Find a quiet spot, then press the button.')}</p>
        <canvas className="voice-wave" ref={canvasRef} width="560" height="120" aria-hidden="true"></canvas>
        <div className="voice-time">
          <b>{clock(seconds)}</b> / 1:00
        </div>
        {!blob ? (
          <div className="voice-actions">
            <button
              type="button"
              className={'voice-btn' + (recording ? ' on' : '')}
              onClick={recording ? stopAll : start}
              aria-label={t(recording ? 'Stop recording' : 'Start recording')}
            >
              <i className={'bi ' + (recording ? 'bi-stop-fill' : 'bi-mic-fill')}></i>
            </button>
          </div>
        ) : (
          <div className="voice-review">
            <audio controls src={audioUrl}></audio>
            <div className="voice-review-actions">
              <button type="button" className="btn btn-ghost" onClick={start}>
                <i className="bi bi-arrow-counterclockwise"></i> {t('Record again')}
              </button>
              <button type="button" className="btn btn-accent" onClick={save} disabled={saving}>
                <i className="bi bi-check2"></i> {t('Add to my card')}
              </button>
            </div>
          </div>
        )}
      </div>
    </Modal>
  );
}
