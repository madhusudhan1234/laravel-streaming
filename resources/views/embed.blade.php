<!DOCTYPE html>
<html lang="en" data-theme="{{ $theme }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $episode['title'] }} - Tech Weekly</title>

<style>
  *, *::before, *::after { box-sizing: border-box; }

  /* No color-scheme here: a mismatch with the host page would make the iframe opaque. */
  html, body { margin: 0; padding: 0; height: 100%; overflow: hidden; background: transparent; }

  :root {
    --bg: #14161f;
    --ink: #f4f1ea;
    --muted: #a9adbf;
    --line: rgba(255, 255, 255, 0.12);
    --soft: rgba(255, 255, 255, 0.07);
    --bar: #4a4f66;
    --accent: #ff6b35;
    --accent-text: #ff8a5c;
  }

  :root[data-theme="light"] {
    --bg: #fbfaf7;
    --ink: #16181f;
    --muted: #535869;
    --line: rgba(22, 24, 31, 0.14);
    --soft: rgba(22, 24, 31, 0.06);
    --bar: #bfc2cf;
    --accent-text: #a93c0c;
  }

  .wrap { container: embed / size; width: 100%; height: 100vh; }

  .player {
    --level: 0;
    position: relative;
    display: flex;
    gap: 10px;
    height: 100%;
    min-height: 120px;
    max-height: 240px;
    padding: 7px 8px;
    overflow: hidden;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: var(--bg);
    color: var(--ink);
    font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    isolation: isolate;
  }

  .glow {
    position: absolute;
    z-index: -1;
    width: 260px;
    height: 260px;
    left: 20px;
    bottom: -150px;
    border-radius: 50%;
    background: radial-gradient(closest-side, var(--accent), transparent);
    opacity: 0.18;
    transition: opacity 0.6s ease;
    pointer-events: none;
  }

  .is-playing .glow { opacity: calc(0.34 + var(--level) * 0.4); transition-duration: 0.15s; }

  .art {
    align-self: center;
    flex-shrink: 0;
    width: 72px;
    height: 72px;
    border-radius: 8px;
    object-fit: cover;
  }

  .body {
    flex: 1;
    min-width: 0;
    display: grid;
    grid-template-columns: minmax(0, auto) minmax(0, 1fr);
    grid-template-rows: auto minmax(20px, 1fr) auto;
    grid-template-areas: "head head" "seek seek" "controls chips";
    column-gap: 10px;
  }

  .head { grid-area: head; display: flex; align-items: baseline; gap: 8px; min-width: 0; line-height: 18px; }
  .number { color: var(--accent-text); font-size: 17px; font-weight: 800; letter-spacing: -0.02em; }
  .title { flex: 1; min-width: 0; margin: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: 13px; font-weight: 600; }

  .logo {
    position: relative;
    display: none;
    flex-shrink: 0;
    color: var(--ink);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    text-decoration: none;
  }

  .logo::before { content: ""; display: inline-block; width: 7px; height: 7px; margin-right: 5px; border-radius: 50%; background: var(--accent); }
  .logo::after { content: ""; position: absolute; inset: -8px -6px -18px; }

  .chips { grid-area: chips; display: none; align-self: center; flex-wrap: wrap; gap: 4px 6px; height: 22px; overflow: hidden; margin: 0; padding: 0; list-style: none; }
  .chips li { padding: 0 8px; max-width: 100%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; border: 1px solid var(--line); border-radius: 11px; background: var(--soft); color: var(--muted); font-size: 11px; line-height: 20px; }

  .seek { grid-area: seek; position: relative; min-height: 20px; cursor: pointer; touch-action: none; border-radius: 6px; }
  .seek canvas { display: none; position: absolute; inset: 0; width: 100%; height: 100%; }
  .track { position: absolute; left: 0; right: 0; top: 50%; height: 6px; margin-top: -3px; overflow: hidden; border-radius: 3px; background: var(--bar); }
  .fill { width: 0; height: 100%; background: var(--accent); }

  .bubble {
    position: absolute;
    top: 0;
    left: 0;
    transform: translateX(-50%);
    padding: 1px 6px;
    border-radius: 5px;
    background: var(--ink);
    color: var(--bg);
    font-size: 11px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
    pointer-events: none;
    visibility: hidden;
  }

  .seek.is-pointing .bubble { visibility: visible; }

  .controls { grid-area: controls; display: flex; align-items: center; gap: 4px; min-width: 0; }

  button, .action { font: inherit; cursor: pointer; }

  .play {
    position: relative;
    flex-shrink: 0;
    width: 46px;
    height: 46px;
    border: 0;
    border-radius: 50%;
    background: var(--accent);
    color: #16181f;
    transition: transform 0.2s ease;
  }

  .play:hover { transform: scale(1.05); }
  .play:active { transform: scale(0.95); }

  /* Two shapes that are the halves of the triangle, then the two pause bars. */
  .play span { position: absolute; inset: 13px; background: currentColor; transition: clip-path 0.25s ease; }
  .play span:first-of-type { clip-path: polygon(15% 0, 58% 25%, 58% 75%, 15% 100%); }
  .play span:last-of-type { clip-path: polygon(57% 24.5%, 100% 50%, 100% 50%, 57% 75.5%); }
  .is-playing .play span:first-of-type { clip-path: polygon(10% 5%, 40% 5%, 40% 95%, 10% 95%); }
  .is-playing .play span:last-of-type { clip-path: polygon(60% 5%, 90% 5%, 90% 95%, 60% 95%); }

  .is-loading .play::after {
    content: "";
    position: absolute;
    inset: 3px;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
  }

  @keyframes spin { to { transform: rotate(360deg); } }

  .tool {
    display: none;
    flex-shrink: 0;
    width: 44px;
    height: 44px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: transparent;
    color: var(--ink);
    font-size: 12px;
    font-weight: 700;
  }

  .tool:hover { background: var(--soft); }
  .tool svg { display: block; margin: auto; }

  .time { margin-left: 6px; white-space: nowrap; color: var(--muted); font-size: 12px; font-variant-numeric: tabular-nums; }
  .time b { color: var(--ink); }

  .end {
    position: absolute;
    inset: 0;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    align-content: center;
    justify-content: center;
    gap: 8px;
    padding: 8px;
    background: var(--bg);
  }

  .end[hidden], .error[hidden] { display: none; }

  .action { display: inline-flex; align-items: center; min-height: 44px; padding: 0 16px; border: 1px solid var(--line); border-radius: 22px; background: var(--soft); color: var(--ink); font-size: 13px; font-weight: 700; text-decoration: none; }
  .action.primary { border-color: var(--accent); background: var(--accent); color: #16181f; }

  .error { position: absolute; left: 8px; right: 8px; top: 6px; margin: 0; padding: 6px 10px; border-radius: 8px; background: #fee2e2; color: #8f1d1d; font-size: 12px; }

  :focus-visible { outline: 3px solid var(--accent-text); outline-offset: 1px; }
  .seek:focus-visible { outline-offset: -1px; }

  @container embed (min-width: 400px) {
    .seek canvas { display: block; }
    .track { display: none; }
    .tool { display: block; }
  }

  @container embed (min-width: 701px) or (min-height: 121px) {
    .art { width: min(100cqh - 16px, 224px, 28cqw); height: min(100cqh - 16px, 224px, 28cqw); }
    .logo { display: block; }
    .chips { display: flex; }
  }

  @container embed (min-height: 150px) {
    .player { padding: 10px 12px; gap: 14px; }
    .body {
      grid-template-columns: minmax(0, 1fr);
      grid-template-rows: auto auto minmax(20px, 1fr) auto;
      grid-template-areas: "head" "chips" "seek" "controls";
      row-gap: 5px;
    }
    .chips { align-self: start; height: auto; max-height: 48px; }
    .title { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; white-space: normal; font-size: 15px; }
    .number { font-size: 22px; }
  }

  /* Narrow but tall: keep the title's width by moving the logo down beside the time. */
  @container embed (max-width: 399.98px) and (min-height: 121px) {
    .art { width: 72px; height: 72px; }
    .logo { position: absolute; left: 12px; bottom: 18px; width: 72px; text-align: center; line-height: 14px; }
  }

  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { transition: none !important; }
    .is-playing .glow { opacity: 0.34; }
  }
</style>
</head>

<body>
<div class="wrap">
  <div class="player" id="player">
    <div class="glow" aria-hidden="true"></div>
    <img class="art" src="/images/image.png" alt="" width="224" height="224">

    <div class="body" id="controlsArea">
      <div class="head">
        <span class="number">#{{ $episode['id'] }}</span>
        <h1 class="title" title="{{ $episode['title'] }}">{{ $headline }}</h1>
        <a class="logo" href="https://weekly.madhusudhansubedi.com.np" target="_blank" rel="noopener">Tech Weekly</a>
      </div>

      @if ($topics)
        <ul class="chips" aria-label="Topics">
          @foreach ($topics as $topic)
            <li>{{ $topic }}</li>
          @endforeach
        </ul>
      @endif

      <div class="seek" id="seek" tabindex="0" role="slider" aria-label="Seek" aria-valuemin="0" aria-valuemax="{{ $duration }}" aria-valuenow="0" aria-valuetext="0:00 of {{ $durationLabel }}">
        <canvas id="wave" aria-hidden="true"></canvas>
        <div class="track" aria-hidden="true"><div class="fill" id="fill"></div></div>
        <span class="bubble" id="bubble" aria-hidden="true"></span>
      </div>

      <div class="controls">
        <button type="button" class="play" id="play" aria-label="Play"><span></span><span></span></button>
        <button type="button" class="tool" id="back" aria-label="Back 10 seconds">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12 5V1L7 6l5 5V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z"/><text x="12" y="16" text-anchor="middle" font-size="7.5" font-weight="700">10</text></svg>
        </button>
        <button type="button" class="tool" id="forward" aria-label="Forward 10 seconds">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12 5V1l5 5-5 5V7a6 6 0 1 0 6 6h2a8 8 0 1 1-8-8z"/><text x="12" y="16" text-anchor="middle" font-size="7.5" font-weight="700">10</text></svg>
        </button>
        <span class="time"><b id="current">0:00</b> / <span id="total">{{ $durationLabel }}</span></span>
        <button type="button" class="tool" id="speed" aria-label="Playback speed 1x">1x</button>
      </div>
    </div>

    <div class="end" id="end" hidden>
      <a class="action primary" href="https://weekly.madhusudhansubedi.com.np" target="_blank" rel="noopener">Listen on Tech Weekly</a>
      @if ($nextId)
        <a class="action" href="/embed/{{ $nextId }}{{ $theme === 'light' ? '?theme=light' : '' }}">Next episode</a>
      @endif
      <button type="button" class="action" id="replay">Replay</button>
    </div>

    <p class="error" id="error" role="alert" hidden></p>

    <audio id="audio" preload="none" src="/api/stream/{{ rawurlencode($episode['filename'] ?? '') }}"></audio>
  </div>
</div>

<script>
(() => {
  const $ = (id) => document.getElementById(id);
  const audio = $('audio');
  const player = $('player');
  const playButton = $('play');
  const seek = $('seek');
  const canvas = $('wave');
  const context2d = canvas.getContext('2d');
  const bubble = $('bubble');
  const endPanel = $('end');
  const errorBox = $('error');

  const episodeId = @json($episode['id'] ?? 0);
  const knownDuration = @json($duration);
  const channel = new BroadcastChannel('audio-player-sync');
  const playerId = `player-${Math.random().toString(36).slice(2)}-${Date.now()}`;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  const duration = () => (Number.isFinite(audio.duration) && audio.duration > 0 ? audio.duration : knownDuration);
  let pendingSeek = null;
  const position = () => pendingSeek ?? audio.currentTime;

  function formatTime(seconds) {
    const total = Math.max(0, Math.floor(seconds || 0));
    const pad = (n) => String(n).padStart(2, '0');
    const h = Math.floor(total / 3600);
    const m = Math.floor((total % 3600) / 60);
    return h ? `${h}:${pad(m)}:${pad(total % 60)}` : `${m}:${pad(total % 60)}`;
  }

  /* ---------- Waveform: generated, seeded by episode id so the shape never changes ---------- */

  function seededShape(seed, length) {
    let state = seed >>> 0;
    const random = () => {
      state = (state + 0x6d2b79f5) >>> 0;
      let t = Math.imul(state ^ (state >>> 15), 1 | state);
      t ^= t + Math.imul(t ^ (t >>> 7), 61 | t);
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
    let previous = 0.5;
    return Array.from({ length }, () => {
      previous = previous * 0.35 + random() * 0.65;
      return 0.18 + previous * 0.72;
    });
  }

  const shape = seededShape(Number(episodeId) || 1, 160);

  let colors;
  let width = 0;
  let height = 0;
  let pointer = null;
  let started = false;
  let rippleStart = 0;
  let onScreen = true;
  let frame = 0;
  let lastDraw = 0;

  let audioContext = null;
  let analyser = null;
  let spectrum = null;

  function resize() {
    const ratio = window.devicePixelRatio || 1;
    width = canvas.clientWidth;
    height = canvas.clientHeight;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    context2d.setTransform(ratio, 0, 0, ratio, 0, 0);
    draw(performance.now());
  }

  function draw(now) {
    const total = duration();
    const progress = total ? Math.min(1, position() / total) : 0;
    const moving = !reducedMotion.matches;
    let level = 0;

    if (analyser && moving && !audio.paused) {
      analyser.getByteFrequencyData(spectrum);
    }

    if (width && height) {
      const count = Math.max(1, Math.floor(width / 5));
      const step = width / count;
      context2d.clearRect(0, 0, width, height);

      for (let i = 0; i < count; i++) {
        const at = (i + 0.5) / count;
        let size = shape[Math.floor(at * shape.length)];

        if (moving) {
          if (!started) {
            size *= 0.86 + 0.14 * Math.sin(now / 900 + i * 0.28);
          } else if (!audio.paused) {
            let voice;
            if (analyser) {
              // Speech lives in the low bins; spread them across the width.
              voice = spectrum[2 + ((i * 7) % 48)] / 255;
            } else {
              voice = 0.45 + 0.3 * Math.sin(now / 170 + i * 0.9) * Math.sin(now / 410 + i * 0.37);
            }
            level += voice;
            size *= 0.62 + voice * 0.65;
          }

          const ripple = (now - rippleStart) / 700;
          if (rippleStart && ripple < 1) {
            size *= 1 + 0.6 * Math.exp(-(((at - ripple) * 10) ** 2));
          }
        }

        if (pointer !== null && moving) {
          size *= 1 + 0.55 * Math.exp(-(((at * width - pointer) / 16) ** 2));
        }

        const barHeight = Math.max(3, Math.min(1, size) * height);
        context2d.fillStyle = at <= progress ? colors.accent : colors.bar;
        context2d.fillRect(i * step + 1, (height - barHeight) / 2, Math.max(2, step - 2), barHeight);
      }

      player.style.setProperty('--level', (level / count).toFixed(3));
    }
  }

  // Bars move before the first play and during playback, never while paused, hidden or off screen.
  function shouldAnimate() {
    return !reducedMotion.matches && onScreen && !document.hidden && endPanel.hidden && (!started || !audio.paused);
  }

  function tick(now) {
    frame = 0;
    if (!shouldAnimate()) return;
    if (started || now - lastDraw > 40) {
      lastDraw = now;
      draw(now);
    }
    frame = requestAnimationFrame(tick);
  }

  function refresh() {
    if (shouldAnimate()) {
      frame ||= requestAnimationFrame(tick);
    } else {
      cancelAnimationFrame(frame);
      frame = 0;
      draw(performance.now());
    }
  }

  function showPosition() {
    const total = duration();
    const now = position();
    $('current').textContent = formatTime(now);
    $('total').textContent = formatTime(total);
    $('fill').style.width = `${total ? Math.min(100, (now / total) * 100) : 0}%`;
    seek.setAttribute('aria-valuemax', Math.floor(total));
    seek.setAttribute('aria-valuenow', Math.floor(now));
    seek.setAttribute('aria-valuetext', `${formatTime(now)} of ${formatTime(total)}`);
    if (!frame) draw(performance.now());
  }

  /* ---------- Voice analyser: optional, playback never depends on it ---------- */

  function connectAnalyser() {
    if (audioContext) {
      audioContext.resume().catch(() => {});
      return;
    }

    // iOS stops Web Audio on screen lock and mutes it with the silent switch, and an
    // iframe sandboxed to an opaque origin would get silence. Leave audio alone there.
    const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent)
      || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const Context = window.AudioContext || window.webkitAudioContext;
    if (!Context || isIOS || window.origin === 'null') return;

    try {
      audioContext = new Context();
      audioContext.resume().then(() => {
        // Routing through a context that is not running would mute the episode.
        if (audioContext.state !== 'running') return;
        const source = audioContext.createMediaElementSource(audio);
        source.connect(audioContext.destination);
        const node = audioContext.createAnalyser();
        node.fftSize = 256;
        node.smoothingTimeConstant = 0.75;
        source.connect(node);
        spectrum = new Uint8Array(node.frequencyBinCount);
        analyser = node;
      }).catch((error) => console.warn('Voice analyser unavailable:', error));
    } catch (error) {
      console.warn('Voice analyser unavailable:', error);
    }
  }

  /* ---------- Playback ---------- */

  // The end panel covers the controls, so take them out of the tab order with it.
  function showEnd(ended) {
    endPanel.hidden = !ended;
    $('controlsArea').inert = ended;
  }

  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
    setTimeout(() => { errorBox.hidden = true; }, 5000);
  }

  function play() {
    showEnd(false);
    channel.postMessage({ type: 'PLAY', playerId, episodeId, timestamp: Date.now() });
    player.classList.toggle('is-loading', audio.readyState < 3);

    // play() must be called straight away, while the click still counts as a user gesture.
    audio.play().catch((error) => {
      // Pausing while the audio is still loading aborts play(); that is not an error
      if (error.name === 'AbortError') return;
      player.classList.remove('is-loading');
      showError(error.name === 'NotAllowedError'
        ? 'Audio playback blocked. Please click play to start.'
        : 'Failed to play audio. Please try again.');
      console.error('Playback error:', error);
    });

    connectAnalyser();
  }

  function toggle() {
    if (audio.paused) {
      play();
    } else {
      audio.pause();
      channel.postMessage({ type: 'PAUSE', playerId, timestamp: Date.now() });
    }
  }

  function seekTo(seconds) {
    const total = duration();
    if (!total) return;
    const target = Math.max(0, Math.min(total, seconds));
    // Nothing is downloaded before the first play, so hold the position until then.
    if (audio.readyState === 0) {
      pendingSeek = target;
    } else {
      audio.currentTime = target;
    }
    showEnd(false);
    showPosition();
  }

  playButton.addEventListener('click', toggle);
  $('replay').addEventListener('click', () => { seekTo(0); play(); playButton.focus(); });
  $('back').addEventListener('click', () => seekTo(position() - 10));
  $('forward').addEventListener('click', () => seekTo(position() + 10));

  const rates = [1, 1.25, 1.5, 2];
  $('speed').addEventListener('click', (event) => {
    const rate = rates[(rates.indexOf(audio.playbackRate) + 1) % rates.length];
    audio.defaultPlaybackRate = rate;
    audio.playbackRate = rate;
    event.currentTarget.textContent = `${rate}x`;
    event.currentTarget.setAttribute('aria-label', `Playback speed ${rate}x`);
  });

  /* ---------- Seeking with pointer and keyboard ---------- */

  let dragging = false;

  function point(event) {
    const box = seek.getBoundingClientRect();
    const x = Math.max(0, Math.min(box.width, event.clientX - box.left));
    const seconds = (x / box.width) * duration();
    pointer = x;
    seek.classList.add('is-pointing');
    bubble.textContent = formatTime(seconds);
    const half = bubble.offsetWidth / 2;
    bubble.style.left = `${Math.max(half, Math.min(box.width - half, x))}px`;
    if (!frame) draw(performance.now());
    return seconds;
  }

  function unpoint() {
    pointer = null;
    seek.classList.remove('is-pointing');
    if (!frame) draw(performance.now());
  }

  seek.addEventListener('pointerdown', (event) => {
    if (event.button !== 0) return;
    dragging = true;
    seek.setPointerCapture(event.pointerId);
    seekTo(point(event));
  });
  seek.addEventListener('pointermove', (event) => {
    const seconds = point(event);
    if (dragging) seekTo(seconds);
  });
  seek.addEventListener('lostpointercapture', (event) => {
    dragging = false;
    if (event.pointerType !== 'mouse') unpoint();
  });
  seek.addEventListener('pointerleave', () => { if (!dragging) unpoint(); });

  seek.addEventListener('keydown', (event) => {
    const targets = {
      ArrowLeft: position() - 10,
      ArrowDown: position() - 10,
      ArrowRight: position() + 10,
      ArrowUp: position() + 10,
      PageDown: position() - 60,
      PageUp: position() + 60,
      Home: 0,
      End: duration(),
    };
    if (!(event.key in targets)) return;
    event.preventDefault();
    seekTo(targets[event.key]);
  });

  document.addEventListener('keydown', (event) => {
    if (event.metaKey || event.ctrlKey || event.altKey) return;
    const onControl = event.target.closest('button, a');
    if (event.key.toLowerCase() === 'k' || (event.key === ' ' && !onControl)) {
      event.preventDefault();
      toggle();
    }
  });

  /* ---------- Audio events ---------- */

  audio.addEventListener('play', () => {
    started = true;
    rippleStart = performance.now();
    player.classList.add('is-playing');
    playButton.setAttribute('aria-label', 'Pause');
    refresh();
  });

  audio.addEventListener('pause', () => {
    player.classList.remove('is-playing', 'is-loading');
    playButton.setAttribute('aria-label', 'Play');
    refresh();
  });

  audio.addEventListener('loadedmetadata', () => {
    if (pendingSeek !== null) {
      audio.currentTime = pendingSeek;
      pendingSeek = null;
    }
    showPosition();
  });
  audio.addEventListener('timeupdate', showPosition);
  audio.addEventListener('seeked', showPosition);
  audio.addEventListener('waiting', () => player.classList.toggle('is-loading', !audio.paused));
  audio.addEventListener('playing', () => player.classList.remove('is-loading'));
  audio.addEventListener('canplay', () => player.classList.remove('is-loading'));

  audio.addEventListener('ended', () => {
    audio.currentTime = 0;
    showEnd(true);
    channel.postMessage({ type: 'STOP', playerId, timestamp: Date.now() });
    refresh();
  });

  audio.addEventListener('error', () => {
    player.classList.remove('is-loading', 'is-playing');
    showError('Failed to load audio file.');
    console.error('Audio error:', audio.error);
  });

  channel.onmessage = (event) => {
    const message = event.data;
    if (!message || message.playerId === playerId) return;
    if (message.type === 'PLAY' && !audio.paused) audio.pause();
  };

  /* ---------- Setup ---------- */

  const styles = getComputedStyle(document.documentElement);
  colors = { accent: styles.getPropertyValue('--accent').trim(), bar: styles.getPropertyValue('--bar').trim() };

  new ResizeObserver(resize).observe(canvas);
  new IntersectionObserver(([entry]) => {
    onScreen = entry.isIntersecting;
    refresh();
  }).observe(player);
  document.addEventListener('visibilitychange', refresh);
  reducedMotion.addEventListener('change', refresh);
  refresh();
})();
</script>
</body>
</html>
