/* VilleConnect - fond vidéo 3D, boutons, cartes 3D, FR/EN. Chargé dans le <head> de chaque page. */
(function () {
  var d = document, r = d.documentElement, base = d.currentScript.src.replace(/js\/vc\.js.*$/, '');
  r.classList.add('vc');
  /* la nuit est le mode par défaut ; le choix est retenu */
  if ((function () { try { return localStorage.getItem('vc_mode'); } catch (e) { return null; } })() === 'jour') r.classList.add('jour');
  var calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  function lire(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function ecrire(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

  d.addEventListener('DOMContentLoaded', function () {
    /* ----- 1. La vidéo : elle reprend où elle en était quand on change de page ----- */
    var fond = d.createElement('div'), video;
    function jour() { return r.classList.contains('jour'); }
    fond.className = 'vc-fond'; fond.setAttribute('aria-hidden', 'true');
    d.body.prepend(fond);
    function film(temps, fondu) {
      var v = d.createElement('video'), ancien = video;
      v.muted = v.loop = v.playsInline = true; v.preload = 'auto'; v.src = base + 'video/' + (jour() ? 'ville-jour.mp4' : 'ville.mp4');
      if (fondu) v.style.opacity = 0;
      v.addEventListener('loadedmetadata', function () { if (temps && temps < v.duration) v.currentTime = temps; if (!arret) v.play().catch(function () {}); }, { once: true });
      /* les deux vidéos ont la même caméra : le jour se lève sans que la voiture change de place */
      v.addEventListener('canplay', function () { if (fondu && ancien) { if (Math.abs(v.currentTime - ancien.currentTime) > .15) v.currentTime = ancien.currentTime; } v.style.opacity = 1; setTimeout(function () { if (ancien) ancien.remove(); }, 950); }, { once: true });
      video = v; fond.append(v);
    }
    var arret = calme || lire('vc_pause') === '1';
    var t0 = 0; try { t0 = +sessionStorage.getItem('vc_t') || 0; } catch (e) {}
    film(t0, false);
    addEventListener('pagehide', function () { try { sessionStorage.setItem('vc_t', video.currentTime); } catch (e) {} });
    /* quand on fait défiler la page, on roule plus vite dans l'avenue */
    var fin; addEventListener('scroll', function () {
      if (arret) return; video.playbackRate = 2; clearTimeout(fin); fin = setTimeout(function () { video.playbackRate = 1; }, 220);
    }, { passive: true });

    /* les images 3D des services suivent aussi le jour et la nuit */
    function images() {
      function chemin(u) { return u.replace(/(assets\/img\/services\/)(jour\/)?/, jour() ? '$1jour/' : '$1'); }
      d.querySelectorAll('img[src*="assets/img/services/"]').forEach(function (i) { i.src = chemin(i.getAttribute('src')); });
      d.querySelectorAll('.vc-panneau').forEach(function (e) { e.style.backgroundImage = chemin(e.style.backgroundImage); });
    }
    if (jour()) images();

    /* ----- 2. Outils : langue + pause ----- */
    var outils = d.createElement('div'); outils.className = 'vc-outils';
    var langue = d.createElement('button'); langue.type = 'button'; langue.className = 'vc-langue'; langue.innerHTML = '<span>FR</span><span>EN</span>'; langue.setAttribute('data-vc-fixe', '');
    var pause = d.createElement('button'); pause.type = 'button'; pause.className = 'vc-pause';
    function icone() {
      pause.innerHTML = arret ? '<svg viewBox="0 0 12 12"><path d="M2 0l10 6-10 6z"/></svg>' : '<svg viewBox="0 0 12 12"><path d="M1 0h3.5v12H1zM7.5 0H11v12H7.5z"/></svg>';
      var en = window.vcLangue && vcLangue.active() === 'en';
      pause.setAttribute('aria-label', arret ? (en ? 'Play background video' : 'Lancer la vidéo de fond') : (en ? 'Pause background video' : 'Mettre la vidéo de fond en pause'));
    }
    pause.onclick = function () { arret = !arret; ecrire('vc_pause', arret ? '1' : '0'); arret ? video.pause() : video.play(); icone(); };
    function etat() { var en = vcLangue.active() === 'en'; langue.classList.toggle('en', en); var t = en ? 'Passer le site en français' : 'Switch the site to English'; langue.setAttribute('aria-label', t); globe.setAttribute('aria-label', t); globe.title = t;
      mode.setAttribute('aria-checked', !jour()); mode.title = en ? (jour() ? 'Night mode' : 'Day mode') : (jour() ? 'Mode nuit' : 'Mode jour'); mode.setAttribute('aria-label', en ? 'Night mode' : 'Mode nuit'); bascule.title = (en ? 'Switch to the ' : 'Passer au ') + autre; bascule.setAttribute('aria-label', bascule.title); icone(); }
    langue.onclick = function () { vcLangue.changer(vcLangue.active() === 'en' ? 'fr' : 'en'); etat(); };
    /* globe : tourne, et change aussi la langue */
    var globe = d.createElement('button'); globe.type = 'button'; globe.className = 'vc-globe';
    globe.innerHTML = '<svg viewBox="0 0 240 60" aria-hidden="true"><path id="vc-terre" d="M117.7 43.6L118.0 43.6L118.1 43.9L117.7 44.3L117.7 44.6L117.2 44.7L116.9 45.3L116.4 45.5L115.9 45.4L115.5 45.3L116.1 44.7L116.6 44.5L117.0 44.2L117.3 43.8L117.6 43.5ZM118.2 42.1L118.5 42.2L118.7 42.5L119.1 42.7L119.5 42.6L119.3 43.1L119.0 43.1L119.0 43.4L118.7 43.8L118.4 43.8L118.4 43.5L117.9 43.2L118.2 42.9L118.2 42.5L118.1 42.2L117.7 41.7L117.7 41.5L118.1 41.8ZM0.0 35.5L119.8 35.6L119.6 35.7L119.5 35.5L119.7 35.5L119.8 35.5L0.0 35.4L0.1 35.3L0.0 35.5ZM76.7 34.5L76.8 35.1L76.7 35.3L76.6 35.2L76.6 35.6L76.5 36.0L76.2 36.8L75.8 37.9L75.4 38.4L74.9 38.4L74.6 38.2L74.4 37.6L74.5 37.1L74.6 36.9L74.8 36.5L74.7 36.1L74.8 35.6L75.0 35.4L75.3 35.3L75.6 35.1L76.0 34.7L76.1 34.6L76.3 34.2L76.5 34.2L76.7 34.5ZM107.9 34.6L108.2 34.7L108.5 35.0L108.5 35.4L108.6 35.6L108.7 36.1L109.2 36.5L109.6 36.8L109.8 37.1L110.0 37.4L110.2 37.5L110.5 38.0L111.0 38.4L111.1 38.9L111.2 39.4L111.1 39.8L111.0 40.3L110.8 40.9L110.4 41.3L110.2 41.7L110.0 42.1L110.0 42.5L109.4 42.6L109.0 42.9L108.5 42.9L108.3 42.6L107.9 42.9L107.4 42.8L106.9 42.7L106.6 42.2L106.4 41.9L106.1 41.7L105.9 41.7L105.8 41.6L106.0 41.2L105.7 41.3L105.3 41.6L105.1 41.3L104.7 40.9L104.3 40.7L103.8 40.5L102.7 40.6L102.0 40.7L101.4 41.0L101.2 41.3L100.7 41.3L100.2 41.3L99.8 41.5L99.5 41.6L99.1 41.7L98.5 41.5L98.3 41.2L98.6 41.1L98.6 40.7L98.4 40.2L98.3 39.8L98.2 39.5L98.0 39.1L97.8 38.7L97.8 38.5L98.1 38.8L97.9 38.3L97.8 38.1L97.9 37.9L97.9 37.5L98.1 37.5L98.5 37.2L98.9 36.9L99.1 36.9L99.6 36.8L99.8 36.7L100.3 36.6L100.6 36.2L100.8 35.9L101.0 35.5L101.3 35.7L101.3 35.4L101.5 35.2L101.7 34.9L101.9 34.7L102.0 34.7L102.4 34.6L102.8 35.0L103.2 35.0L103.3 34.5L103.4 34.4L103.7 34.1L104.2 34.0L103.9 33.8L104.3 33.8L104.8 34.0L105.1 34.1L105.4 34.0L105.7 34.1L105.4 34.4L105.4 34.6L105.1 34.9L105.4 35.2L105.9 35.4L106.2 35.6L106.4 35.8L107.0 35.8L107.1 35.5L107.2 35.0L107.2 34.8L107.2 34.3L107.2 34.1L107.4 33.8L107.5 33.6L107.6 33.9L107.7 34.1L107.9 34.5ZM104.7 30.4L105.2 31.1L105.8 30.6L106.4 30.7L107.0 30.9L108.2 31.3L108.6 31.6L109.2 32.0L109.0 32.2L109.4 32.7L109.8 33.0L110.0 33.2L110.3 33.4L110.0 33.6L109.6 33.4L109.0 33.2L108.7 32.7L108.0 32.6L107.8 33.0L107.4 33.1L106.7 32.8L106.3 32.8L106.0 32.5L106.1 32.1L105.3 31.5L104.6 31.2L104.3 31.4L104.3 31.1L104.4 30.8L104.6 30.7L103.9 30.5L103.5 30.3L104.1 30.1L104.7 30.4ZM101.7 29.5L101.2 29.9L100.4 29.9L100.0 30.2L100.5 30.3L101.1 30.4L100.8 30.5L100.8 31.1L101.1 31.6L100.9 31.9L100.9 31.5L100.5 31.5L100.3 31.2L100.1 31.0L100.1 31.8L99.8 31.8L99.8 31.2L99.6 30.9L99.8 30.5L100.0 29.8L100.6 29.7L101.4 29.7L101.7 29.5ZM95.3 32.0L94.6 31.7L94.1 31.2L93.6 30.7L93.1 29.9L92.9 29.4L92.4 28.9L91.8 28.3L92.0 28.2L92.8 28.6L93.2 28.9L93.9 29.3L94.4 29.8L94.5 30.2L94.8 30.4L95.0 30.8L95.4 31.0L95.3 32.0ZM99.3 29.4L99.3 29.7L99.2 30.3L98.8 30.8L98.7 31.2L98.2 31.2L97.8 31.0L97.2 31.0L96.7 31.0L96.5 30.4L96.3 29.9L96.6 29.3L97.1 29.4L97.3 29.0L97.9 28.7L98.2 28.4L98.7 28.0L99.0 27.7L99.2 28.0L99.7 28.2L99.5 28.3L99.3 28.6L99.3 29.2ZM107.0 17.6L106.9 18.1L106.3 18.4L105.3 18.8L105.0 18.5L104.1 18.7L104.0 19.0L103.6 19.7L103.5 19.2L103.1 18.9L103.6 18.6L104.2 18.2L105.2 18.2L105.8 17.7L106.5 17.3L106.6 16.5L107.1 16.2L107.3 16.9L107.0 17.6ZM59.0 10.5L59.0 10.8L59.3 11.0L59.3 11.4L59.9 11.8L60.2 12.4L60.5 12.6L60.5 12.9L59.7 13.1L59.0 13.1L58.5 13.2L58.1 13.3L58.9 12.9L58.2 12.7L58.4 12.4L59.0 12.2L58.8 11.8L58.3 11.6L58.3 11.4L58.1 11.2L58.1 10.7L58.6 10.5ZM0.0 7.0L1.7 7.6L1.9 7.9L2.7 7.7L3.0 8.2L2.5 8.5L2.0 8.6L1.3 8.4L0.9 8.2L0.4 8.1L0.0 8.0L0.0 8.3L119.6 8.5L119.4 8.6L119.8 9.0L119.7 9.2L118.2 9.4L117.4 9.7L116.8 10.0L115.4 10.1L115.0 10.1L114.4 10.3L114.0 10.7L114.4 11.3L113.9 11.6L113.5 11.9L112.8 12.3L112.3 13.0L112.0 12.3L112.0 11.1L112.3 10.7L113.4 10.2L114.6 9.6L114.4 9.2L113.4 9.8L112.2 9.5L111.7 10.3L110.4 10.4L109.9 10.1L108.5 10.2L106.3 11.0L105.6 11.8L106.1 12.1L106.6 11.9L107.1 12.6L106.8 13.3L106.2 14.3L105.6 15.0L105.0 15.5L104.3 15.7L103.6 15.8L103.5 15.9L103.2 16.1L103.1 16.4L102.9 16.6L102.5 16.7L102.5 16.9L102.8 17.1L103.2 17.7L103.0 18.3L102.5 18.5L102.1 18.4L102.0 17.8L102.1 17.4L101.9 17.4L101.7 17.4L101.6 17.3L101.7 17.1L101.8 16.9L101.6 16.8L101.0 16.8L100.4 17.0L100.5 16.7L100.5 16.4L99.9 16.7L99.3 16.9L99.4 17.3L99.6 17.5L100.3 17.4L100.8 17.5L100.4 17.8L99.9 18.1L100.1 18.5L100.4 19.2L100.6 19.7L100.5 20.0L100.6 20.3L100.4 20.6L99.9 21.4L99.1 22.1L98.3 22.4L97.9 22.5L97.3 22.8L96.8 23.2L96.5 23.0L96.2 22.8L95.6 23.1L95.2 23.6L95.8 24.4L96.3 24.9L96.4 26.1L95.7 26.5L95.1 27.1L95.0 26.7L94.5 26.5L94.2 25.9L93.6 25.8L93.4 25.5L93.2 26.4L93.1 26.9L93.4 27.2L93.7 27.7L94.0 27.9L94.3 28.2L94.5 28.6L94.5 28.9L94.6 29.2L94.7 29.6L94.2 29.3L93.8 28.9L93.5 28.4L93.4 28.0L93.2 27.7L93.0 27.4L92.8 27.4L92.8 27.0L92.8 26.4L92.8 26.0L92.7 25.5L92.5 24.6L92.2 24.5L91.6 24.7L91.5 24.2L91.2 23.5L91.0 23.4L90.7 22.9L90.6 22.6L90.2 22.4L90.1 22.7L89.9 22.7L89.7 22.6L89.4 22.8L89.0 23.1L88.4 23.5L87.7 24.1L87.4 24.5L86.9 24.7L86.7 25.0L86.8 25.7L86.6 26.5L86.3 26.8L86.1 27.0L85.8 27.3L85.4 26.6L85.1 26.1L84.9 25.3L84.5 24.7L84.3 23.6L84.2 22.9L83.5 23.0L83.2 22.5L82.7 22.1L82.4 21.8L81.5 21.6L80.5 21.6L79.5 21.5L79.0 21.0L78.6 21.0L77.8 21.1L77.2 20.7L76.7 20.0L76.3 19.9L76.0 20.0L76.0 20.2L76.3 20.8L76.5 21.0L76.7 21.2L76.7 21.5L76.9 21.7L76.9 21.5L77.1 21.3L77.2 21.6L77.2 21.9L77.3 22.0L77.8 21.9L78.2 21.7L78.7 21.3L78.8 21.2L78.8 21.4L78.9 21.9L79.4 22.1L79.7 22.3L79.9 22.5L79.8 22.8L79.6 23.0L79.3 23.2L79.2 23.4L79.2 23.7L78.9 23.8L78.8 24.0L78.4 24.1L78.3 24.4L77.9 24.4L77.5 24.5L77.4 24.8L76.5 25.1L76.1 25.4L75.8 25.5L75.3 25.6L75.1 25.7L75.0 25.8L74.7 25.8L74.4 25.6L74.4 25.3L74.2 24.9L74.2 24.8L74.3 24.6L74.1 24.3L73.9 24.1L73.6 23.5L73.3 23.2L73.0 22.7L72.8 22.1L72.5 21.9L72.4 21.6L72.2 21.4L71.9 20.9L71.5 20.6L71.6 20.3L71.6 20.2L71.5 20.6L71.3 20.8L71.0 20.5L70.8 20.1L71.1 20.8L71.5 21.5L71.9 22.0L71.8 22.3L72.3 22.7L72.3 23.1L72.5 23.8L72.8 24.0L73.1 24.7L73.7 25.2L74.1 25.6L74.4 25.8L74.4 26.0L74.4 26.2L74.6 26.4L74.9 26.5L75.5 26.4L76.0 26.3L76.3 26.2L76.6 26.1L76.9 26.0L77.0 26.1L77.0 26.5L76.9 26.9L76.5 27.7L75.9 28.6L75.2 29.3L74.4 29.9L73.9 30.5L73.6 30.7L73.4 30.9L73.3 31.2L73.1 31.6L72.9 32.2L73.2 32.4L73.1 32.7L73.2 33.0L73.4 33.4L73.5 33.9L73.5 34.7L73.5 35.1L73.2 35.6L72.5 35.9L72.0 36.3L71.6 36.6L71.7 37.1L71.8 37.4L71.8 37.7L71.9 37.9L71.7 38.2L71.0 38.5L70.9 38.7L70.9 38.9L70.8 39.4L70.5 39.8L70.3 40.0L70.0 40.4L69.4 40.9L68.8 41.2L68.6 41.3L68.2 41.3L67.7 41.3L67.2 41.4L66.7 41.6L66.4 41.5L66.1 41.3L66.0 40.9L66.1 40.6L65.7 40.0L65.4 39.5L65.1 39.0L64.9 38.5L64.8 37.6L64.6 37.2L64.3 36.6L63.9 36.0L63.9 35.6L64.0 35.0L64.2 34.5L64.4 34.2L64.6 33.8L64.5 33.5L64.3 33.1L64.4 32.9L64.2 32.3L64.1 32.0L64.0 31.7L63.4 31.0L62.9 30.4L63.0 30.2L63.2 29.7L63.2 29.2L63.1 28.8L62.9 28.5L62.8 28.4L62.4 28.5L62.0 28.6L61.7 28.1L61.2 27.9L60.6 28.0L59.8 28.2L59.3 28.4L58.9 28.3L58.5 28.3L57.8 28.4L57.4 28.5L57.0 28.4L56.4 28.0L56.1 27.7L55.7 27.4L55.6 27.0L55.3 26.7L55.1 26.6L55.1 26.4L54.8 26.2L54.6 26.1L54.5 25.9L54.4 25.6L54.3 25.2L54.3 25.0L54.5 24.6L54.6 24.3L54.6 23.6L54.6 23.3L54.3 23.0L54.3 22.7L54.6 22.4L54.7 22.1L55.0 21.8L55.1 21.5L55.4 21.1L55.8 20.7L56.4 20.4L56.8 20.0L56.9 19.3L57.1 18.9L57.7 18.6L58.0 18.1L58.5 18.2L59.1 18.3L59.6 18.1L60.2 17.9L61.1 17.7L61.8 17.8L62.4 17.6L62.8 17.7L63.4 17.6L63.7 17.6L63.5 17.9L63.6 18.1L63.4 18.6L63.6 18.7L63.8 19.0L64.4 19.0L65.1 19.2L65.5 19.6L66.4 19.9L66.7 19.7L66.7 19.3L67.2 19.1L67.7 19.3L68.0 19.3L68.4 19.5L69.2 19.6L69.6 19.7L70.0 19.5L70.6 19.5L70.7 19.6L71.3 19.7L71.5 19.5L71.6 19.3L71.7 19.0L71.8 18.7L72.0 18.5L72.0 18.1L72.1 17.8L71.6 17.7L70.8 18.0L70.2 17.8L69.9 18.0L69.2 17.8L68.8 17.3L68.7 16.8L69.6 16.5L70.4 16.3L71.2 16.0L72.3 16.2L73.2 16.3L73.9 16.2L73.8 15.8L73.4 15.6L72.9 15.2L72.2 14.9L72.7 14.6L73.0 14.3L72.7 14.3L72.3 14.4L71.7 14.6L71.8 14.9L72.1 15.0L71.3 15.2L71.2 15.0L70.9 14.8L71.1 14.6L70.6 14.4L70.1 14.7L69.9 15.0L69.6 15.0L69.3 15.6L69.3 16.0L69.7 16.2L69.2 16.3L68.8 16.6L68.7 16.4L68.3 16.4L68.1 16.6L67.8 16.7L67.5 16.6L67.8 16.9L67.8 17.2L68.0 17.4L67.8 17.5L67.7 17.9L67.2 17.7L67.0 17.2L66.7 16.9L66.7 16.8L66.5 16.6L66.5 16.2L66.5 16.0L66.3 15.9L65.8 15.7L65.3 15.5L65.1 15.2L65.0 15.0L64.7 15.1L64.6 14.8L64.1 14.9L64.1 15.1L64.5 15.5L65.0 16.0L65.4 16.1L65.6 16.3L66.1 16.5L66.1 16.7L65.6 16.5L65.7 16.9L65.5 17.1L65.2 17.4L65.3 17.1L65.2 16.8L65.0 16.6L64.7 16.4L64.3 16.2L63.7 15.9L63.4 15.4L63.0 15.2L62.6 15.4L62.2 15.6L61.0 15.6L61.0 16.0L60.3 16.3L60.0 16.6L60.0 17.1L59.8 17.5L59.3 17.8L58.5 17.8L58.2 18.0L57.9 17.9L57.5 17.6L57.2 17.7L57.1 17.4L56.9 17.2L56.9 16.9L57.0 16.6L57.1 16.3L57.0 16.0L56.9 15.7L57.7 15.5L58.6 15.5L59.4 15.5L59.6 14.7L59.0 14.1L58.5 13.8L59.5 13.8L59.7 13.6L60.5 13.0L61.1 12.9L61.6 12.3L62.3 12.2L62.6 12.1L62.9 12.0L62.8 11.7L62.7 11.2L62.8 11.0L63.3 10.9L63.5 10.9L63.5 11.1L63.6 11.3L63.2 11.5L63.3 11.8L63.6 12.0L64.2 11.8L64.7 12.1L65.5 11.8L66.2 11.8L66.6 11.9L67.1 11.6L67.0 11.1L67.5 10.7L68.0 11.0L68.1 10.5L67.8 10.5L68.2 10.2L69.0 10.2L69.7 10.0L68.8 9.9L67.6 10.1L67.1 9.8L67.0 9.1L67.5 8.7L68.5 8.3L68.0 8.0L67.1 8.3L66.6 8.8L65.7 9.6L66.3 10.0L65.6 10.4L65.3 11.3L64.7 11.5L64.2 11.2L63.7 10.4L62.8 10.6L61.9 10.5L61.7 9.3L62.9 8.8L64.1 8.0L65.5 7.1L67.1 6.6L68.2 6.3L69.4 6.3L70.0 6.6L70.7 6.7L72.2 7.0L73.7 7.5L73.3 7.9L71.3 7.7L71.6 8.0L72.1 8.6L72.4 8.6L72.4 8.3L73.5 8.4L74.0 7.8L74.7 8.0L74.6 7.5L74.5 7.1L75.6 7.4L75.2 7.7L76.0 7.7L76.7 7.3L78.2 7.1L78.2 7.3L79.1 7.2L80.0 7.2L80.0 6.8L81.2 6.8L82.8 7.3L82.7 7.0L82.3 6.8L82.2 6.4L82.8 6.0L83.3 5.7L84.3 5.9L84.2 6.3L84.2 7.0L84.4 7.4L84.1 7.9L84.6 7.7L85.0 7.4L85.0 7.0L84.5 6.8L84.4 6.2L84.9 5.7L85.2 5.9L85.5 6.3L85.9 5.9L87.2 6.1L86.8 5.5L88.2 5.4L88.7 5.2L89.4 5.0L91.0 4.7L92.0 4.6L93.0 4.5L93.7 4.4L94.8 4.1L94.9 4.3L95.7 4.5L97.0 4.4L98.0 4.7L97.6 5.0L96.5 5.3L97.4 5.4L97.8 5.6L98.5 5.4L99.7 5.6L101.1 5.4L102.3 5.5L103.0 5.9L103.2 6.3L104.1 6.1L105.2 6.1L106.1 6.1L106.4 5.9L109.8 5.9L111.0 6.4L113.0 6.4L113.2 6.8L114.1 6.8L115.3 6.8L116.5 7.1L116.7 6.8L117.9 6.7L119.5 6.9ZM0.0 6.2L120.0 6.4L119.6 6.4L119.6 6.3L0.0 6.2ZM29.8 6.8L30.3 6.9L30.6 7.4L31.2 7.4L31.5 6.7L32.5 6.8L32.9 7.1L32.9 7.5L32.2 7.9L31.4 7.8L31.0 8.3L30.5 8.6L29.8 8.8L29.4 9.1L28.6 9.7L28.4 10.4L29.1 10.7L29.7 10.9L30.7 11.2L31.3 11.4L32.2 11.6L32.5 11.9L32.9 12.6L33.6 12.8L33.6 12.0L33.9 11.6L34.5 11.2L34.2 10.6L34.2 10.0L34.0 9.2L34.8 9.2L35.4 9.2L36.1 9.5L36.8 9.6L36.9 10.3L37.4 10.6L38.3 10.0L38.7 10.2L39.5 11.0L39.8 11.4L40.7 11.7L41.0 12.1L41.4 12.2L41.2 12.7L40.4 13.0L39.4 13.3L38.2 13.2L37.6 13.5L36.7 14.1L36.6 14.3L37.8 13.6L38.6 13.8L38.4 14.3L38.9 14.8L39.8 14.3L40.1 14.7L38.9 15.1L38.2 15.5L37.9 15.2L38.0 14.9L37.7 15.1L37.0 15.3L36.4 15.7L36.4 15.9L36.6 16.1L36.7 16.0L36.5 16.2L36.0 16.2L35.7 16.3L35.9 16.3L35.6 16.5L35.3 16.4L35.3 16.5L35.0 17.0L34.9 16.9L34.9 17.0L35.0 17.2L34.7 17.6L34.8 17.4L34.5 17.0L34.6 17.3L34.6 17.4L34.7 17.7L34.8 18.1L34.2 18.5L33.8 18.7L33.6 18.9L33.0 19.3L32.8 19.8L33.0 20.3L33.2 20.7L33.3 21.3L33.2 21.6L32.9 21.6L32.8 21.4L32.4 20.8L32.4 20.5L32.1 20.0L31.6 20.1L31.4 19.9L30.8 19.9L30.3 19.9L30.2 20.0L30.3 20.2L30.1 20.2L29.7 20.3L29.2 20.1L28.7 20.1L28.1 20.4L27.6 20.7L27.5 21.1L27.6 21.4L27.4 21.9L27.4 22.5L27.5 22.9L27.8 23.4L28.0 23.7L28.5 24.0L29.1 23.8L29.5 23.7L29.8 23.4L29.9 23.0L30.5 22.8L31.0 22.8L31.1 23.1L30.8 23.5L30.8 23.7L30.6 23.8L30.6 23.9L30.6 24.0L30.6 24.2L30.6 24.3L30.5 24.6L30.4 24.7L30.5 24.7L30.6 24.8L30.8 24.7L30.9 24.7L31.2 24.7L31.3 24.7L31.5 24.7L31.7 24.7L31.9 24.7L32.1 24.9L32.3 25.0L32.2 25.1L32.2 25.3L32.1 25.6L32.2 25.9L32.1 26.0L32.0 26.2L32.1 26.4L32.3 26.7L32.6 26.9L32.7 27.0L32.9 27.1L33.2 27.0L33.5 26.8L33.6 26.8L34.0 26.9L34.2 27.1L34.6 26.9L34.8 26.7L35.0 26.3L35.3 26.2L35.8 26.1L36.1 25.9L36.3 26.0L36.2 26.2L36.1 26.3L36.0 26.7L36.2 27.0L36.2 26.6L36.6 26.2L36.7 25.9L37.0 26.2L37.3 26.5L37.9 26.5L38.4 26.6L38.6 26.5L39.4 26.4L39.2 26.7L39.7 26.9L39.9 27.1L40.3 27.3L40.5 27.7L40.8 27.9L41.4 28.1L41.7 28.0L42.1 28.1L42.7 28.5L42.9 28.6L43.2 29.4L43.4 29.7L43.2 30.0L43.8 30.4L44.5 30.3L45.2 30.7L45.5 30.8L46.7 31.0L47.6 31.6L48.1 31.7L48.4 32.2L48.3 33.0L47.7 33.7L47.2 34.3L47.0 34.6L46.9 35.7L46.8 36.1L46.4 37.0L46.1 37.5L45.6 37.7L44.9 37.9L44.1 38.3L43.8 38.9L43.8 39.4L43.5 39.7L42.8 40.6L42.4 41.1L42.1 41.5L41.4 41.6L41.0 41.5L40.5 41.3L40.9 41.8L41.1 42.1L40.8 42.7L39.6 43.0L39.3 43.1L39.3 43.6L38.7 43.7L38.3 43.7L38.6 44.1L38.8 44.2L38.3 44.5L38.1 45.0L37.6 45.2L37.8 45.7L38.0 46.0L37.4 46.6L37.0 46.9L37.3 47.5L36.8 47.4L36.4 47.6L36.2 48.0L35.4 47.6L34.9 47.2L34.8 46.8L34.9 45.9L34.8 45.5L35.2 44.7L35.8 44.1L35.4 44.5L35.3 43.9L35.6 43.1L35.5 42.4L35.8 41.8L36.2 40.8L36.2 40.0L36.4 39.2L36.5 37.9L36.6 36.6L36.2 35.9L35.5 35.5L34.7 34.9L34.6 34.5L34.0 33.5L33.5 32.6L33.2 32.2L33.0 31.9L33.0 31.3L33.4 30.9L33.2 30.9L33.1 30.7L33.1 30.3L33.3 29.9L33.5 29.7L33.7 29.4L33.8 29.2L34.0 29.1L34.3 28.7L34.2 28.4L34.2 28.1L34.0 27.6L33.9 27.3L33.9 27.2L33.6 27.0L33.4 27.1L33.2 27.2L33.3 27.5L33.2 27.6L33.0 27.4L32.8 27.4L32.6 27.3L32.4 27.2L32.3 27.3L32.1 27.1L32.1 27.0L31.9 26.8L31.8 26.7L31.7 26.7L31.6 26.7L31.4 26.6L31.4 26.4L31.4 26.3L31.2 26.1L30.9 25.8L30.8 25.6L30.9 25.7L30.7 25.5L30.5 25.6L30.2 25.5L30.0 25.4L29.6 25.4L29.3 25.2L28.7 24.7L28.2 24.6L27.8 24.8L27.3 24.6L26.8 24.4L26.1 24.1L25.8 24.0L25.4 23.8L24.8 23.4L24.9 23.2L24.9 23.0L24.8 22.7L24.7 22.4L24.0 21.8L23.6 21.5L23.6 21.2L23.2 20.9L22.9 20.7L22.6 20.3L22.4 20.0L22.3 19.6L21.9 19.5L21.7 19.5L21.8 19.9L22.1 20.3L22.2 20.4L22.3 20.5L22.5 20.8L22.8 21.1L23.0 21.6L23.1 21.9L23.4 22.1L23.5 22.3L23.3 22.4L23.0 22.0L22.6 21.8L22.6 21.3L22.2 21.1L22.1 21.0L21.6 20.8L21.8 20.8L21.9 20.5L21.5 20.1L21.2 19.7L21.0 19.2L20.7 18.8L20.5 18.7L20.2 18.6L19.8 18.5L19.4 17.9L19.2 17.4L18.8 17.0L18.5 16.6L18.6 16.0L18.6 15.4L18.6 14.4L18.4 13.9L19.0 14.0L19.2 14.2L19.1 13.7L18.4 13.3L17.5 13.1L17.4 12.6L16.9 12.1L16.5 11.7L16.0 11.5L15.5 10.9L15.0 10.6L14.1 10.5L13.1 10.1L12.0 10.0L11.0 9.7L10.7 10.0L10.1 10.1L9.4 10.3L9.5 9.8L9.8 9.6L9.1 10.0L8.9 10.4L8.2 10.8L7.8 11.0L7.2 11.3L6.6 11.5L5.9 11.7L5.1 11.9L5.4 11.7L6.1 11.4L6.6 11.2L7.2 10.9L7.5 10.6L7.3 10.5L7.0 10.5L6.7 10.5L6.2 10.4L6.0 10.2L5.8 10.0L5.1 9.9L4.9 9.6L4.8 9.3L5.1 9.0L5.6 9.0L6.2 8.8L6.3 8.6L6.4 8.4L5.8 8.5L5.5 8.5L4.5 8.4L4.0 8.1L5.2 7.8L5.4 8.0L5.8 7.8L5.2 7.5L4.4 7.2L5.2 7.0L5.7 6.7L6.4 6.5L7.3 6.4L8.3 6.3L8.7 6.4L9.2 6.5L10.1 6.5L11.4 6.6L12.1 6.6L13.0 6.8L14.2 7.0L14.8 6.9L15.7 6.8L16.7 6.6L17.2 6.7L17.5 6.5L18.5 6.6L19.0 6.8L19.5 6.7L20.8 7.0L21.6 7.0L21.6 7.4L23.1 7.4L23.7 7.5L23.7 7.2L24.3 7.1L24.9 7.1L25.6 7.3L26.7 7.4L27.1 7.2L28.0 7.3L28.2 7.3L28.6 7.0L27.8 6.6L28.3 6.0L29.0 6.2L29.2 6.8ZM21.9 5.6L22.5 5.7L23.4 5.7L23.9 6.1L23.9 5.6L24.5 5.6L25.1 6.1L25.7 6.5L26.3 6.8L26.0 7.0L25.3 7.0L24.3 7.0L22.7 7.1L22.0 7.0L21.3 6.9L21.1 6.6L22.1 6.6L21.9 6.5L20.7 6.5L21.3 6.2L20.2 6.1L20.7 5.8L21.9 5.6ZM31.1 5.6L31.7 5.6L33.1 5.8L33.7 5.9L34.8 5.9L35.3 6.2L36.3 6.4L37.4 6.6L37.1 7.1L38.4 7.4L39.4 7.7L38.7 8.3L37.8 7.9L37.3 8.1L38.1 8.5L38.4 8.9L37.9 9.0L37.5 9.0L37.9 9.4L36.3 9.0L36.0 8.8L35.1 8.4L34.1 8.6L34.0 8.2L35.3 8.2L35.4 7.9L35.7 7.4L35.1 7.1L34.6 7.0L33.9 6.7L33.5 6.7L31.7 6.7L30.4 6.5L30.5 6.3L29.9 5.9L30.5 5.5L31.1 5.6ZM79.2 6.4L77.9 6.4L77.2 6.2L77.5 5.9L78.1 5.5L78.6 5.1L79.3 4.8L81.5 4.5L82.7 4.4L82.7 4.6L80.5 4.9L79.0 5.6L78.5 6.2ZM28.4 4.3L29.5 4.4L29.7 4.6L30.3 4.8L31.2 4.8L32.4 4.7L33.3 4.9L33.2 5.1L32.3 5.1L30.6 5.2L29.2 5.1L29.0 4.7L28.0 4.5L27.8 4.3ZM37.2 2.3L38.8 2.4L39.4 2.5L37.7 2.8L38.2 2.8L36.8 3.1L35.6 3.5L34.4 3.6L34.6 3.7L34.6 3.9L33.9 4.2L33.5 4.3L34.0 4.4L32.3 4.5L30.8 4.5L30.1 4.3L30.6 4.0L31.7 4.2L30.7 3.9L31.5 3.7L31.2 3.4L31.9 3.3L32.7 3.2L30.8 3.2L29.9 2.9L29.5 2.7L30.4 2.6L31.5 2.4L32.3 2.6L33.0 2.3L34.6 2.3L35.7 2.3L37.2 2.3ZM51.0 2.2L52.4 2.6L49.4 2.6L50.7 2.6L52.4 2.6L52.3 2.9L54.7 2.7L55.9 2.9L54.4 3.2L54.1 3.3L53.4 3.7L53.8 4.3L52.8 4.5L53.5 4.9L53.5 5.2L53.2 5.4L52.6 5.6L52.6 5.8L51.9 5.8L52.2 6.0L52.7 6.4L51.9 6.4L51.6 6.4L52.1 6.6L51.7 6.9L49.8 7.3L49.1 7.4L47.9 8.0L47.2 8.1L46.4 8.4L46.3 8.8L45.9 9.4L45.5 10.0L44.6 9.7L43.6 9.5L42.8 8.8L42.6 8.3L42.2 7.7L42.3 7.2L43.0 7.0L42.7 6.8L42.2 6.9L41.7 6.6L42.2 6.4L42.3 6.3L41.7 6.2L41.8 5.8L41.3 5.4L40.5 5.0L39.6 4.6L38.0 4.6L36.8 4.5L37.1 4.2L36.3 4.1L35.6 3.9L38.1 3.5L37.3 3.3L38.8 2.9L39.1 2.7L40.9 2.6L42.3 2.7L44.0 2.6L45.2 2.8L44.4 2.5L46.7 2.3L48.3 2.1Z"/><use href="#vc-terre" x="120"/></svg>';
    globe.onclick = function () { langue.click(); };
    /* interrupteur jour / nuit */
    var mode = d.createElement('button'); mode.type = 'button'; mode.className = 'vc-mode'; mode.setAttribute('role', 'switch');
    mode.innerHTML = '<i><svg class="lune" viewBox="0 0 24 24" fill="currentColor"><path d="M21 14.5A9 9 0 0 1 9.5 3a9 9 0 1 0 11.500 11.500z"/></svg><svg class="soleil" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.600" stroke-linecap="round"><circle cx="12" cy="12" r="4.500" fill="currentColor"/><path d="M12 1.500v3M12 19.500v3M1.500 12h3M19.500 12h3M4.600 4.600l2 2M17.400 17.400l2 2M4.600 19.400l2-2M17.400 6.600l2-2"/></svg></i>';
    mode.onclick = function () {
      r.classList.toggle('jour'); ecrire('vc_mode', jour() ? 'jour' : 'nuit');
      dispatchEvent(new CustomEvent('vc-mode', { detail: jour() ? 'jour' : 'nuit' })); film(video.currentTime, true); images(); etat(); graphiques();
    };
    /* ----- Bouton Front Office <-> Back Office : écran de chargement, puis page de connexion de l'autre côté ----- */
    var admin = /\/views\/back\//.test(location.pathname), bascule = d.createElement('a'), autre = admin ? 'Front Office' : 'Back Office';
    bascule.className = 'vc-bascule'; bascule.href = base.replace(/assets\/$/, '') + (admin ? 'frontoffice.php' : 'backoffice.php');
    bascule.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h15M15 4l4 4-4 4M20 16H5M9 12l-4 4 4 4"/></svg><span data-vc-fixe>' + autre + '</span>';
    bascule.onclick = function (e) {
      if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return; // ouvrir dans un nouvel onglet reste possible
      e.preventDefault(); if (d.querySelector('.vc-passage')) return;
      var p = d.createElement('div'); p.className = 'vc-passage'; p.setAttribute('role', 'status');
      p.innerHTML = '<div class="vc-passage-rond"><i>VC</i></div><strong data-vc-fixe>' + autre + '</strong><p>Chargement de la page de connexion...</p>';
      d.body.append(p); try { sessionStorage.setItem('vc_passage', '1'); } catch (x) {}
      setTimeout(function () { location.href = bascule.href; }, calme ? 0 : 900);
    };
    /* retour avec la flèche du navigateur : l'écran de chargement ne reste pas affiché */
    addEventListener('pageshow', function (e) { var p = d.querySelector('.vc-passage'); if (e.persisted && p) p.remove(); });
    /* arrivée sur l'autre côté : la page de connexion apparaît en douceur */
    try { if (sessionStorage.getItem('vc_passage')) { sessionStorage.removeItem('vc_passage'); if (d.querySelector('.vc-acces')) r.classList.add('vc-arrivee'); } } catch (x) {}
    outils.append(bascule, globe, langue, mode, pause);
    var place = d.querySelector('.vc-navbar .navbar-nav, .topbar nav, .vc-admin-topbar > :last-child, header.sticky [class*="2xsm:gap-3"]');
    if (place) place.append(outils); else { outils.classList.add('flottant'); d.body.append(outils); }
    vcLangue.changer(lire('vc_langue') === 'en' ? 'en' : 'fr'); etat();

    /* ----- 3. Boutons : lumière sous la souris + onde au clic ----- */
    var SEL = '.btn, .vc-touche, .bg-brand-500';
    d.addEventListener('pointermove', function (e) {
      var b = e.target.closest && e.target.closest(SEL);
      if (b) { var q = b.getBoundingClientRect(); b.style.setProperty('--mx', e.clientX - q.left + 'px'); b.style.setProperty('--my', e.clientY - q.top + 'px'); }
      if (calme || e.pointerType !== 'mouse') return;
      var c = e.target.closest && e.target.closest('.course-item, .venue-card, .vc-3d');
      if (c !== carte) { poser(); carte = c; }
      if (c) { var k = c.getBoundingClientRect(); c.style.setProperty('--ry', ((e.clientX - k.left) / k.width - .5) * 11 + 'deg'); c.style.setProperty('--rx', (.5 - (e.clientY - k.top) / k.height) * 9 + 'deg'); }
    });
    var carte = null; function poser() { if (carte) { carte.style.setProperty('--rx', '0deg'); carte.style.setProperty('--ry', '0deg'); } }
    d.addEventListener('pointerdown', function (e) {
      var b = e.target.closest && e.target.closest('.btn, .vc-touche'); if (!b || calme) return;
      var q = b.getBoundingClientRect(), o = d.createElement('span'); o.className = 'vc-onde'; o.style.left = e.clientX - q.left + 'px'; o.style.top = e.clientY - q.top + 'px';
      b.append(o); setTimeout(function () { o.remove(); }, 650);
    });

    /* logo : chaque lettre saute l'une après l'autre au survol */
    d.querySelectorAll('.vc-logo').forEach(function (l) {
      var n = l.lastChild; if (!n || n.nodeType !== 3) return;
      var f = d.createElement('span'); f.setAttribute('data-vc-fixe', ''); f.setAttribute('aria-label', n.data.trim());
      n.data.trim().split('').forEach(function (c, i) { var b = d.createElement('b'); b.textContent = c; b.style.setProperty('--k', i); b.setAttribute('aria-hidden', 'true'); f.append(b); });
      n.replaceWith(f); if (l.tagName === 'A') { f.style.display = 'inline-block'; }
    });

    /* petite torche transparente autour de la souris (mode nuit seulement) */
    if (matchMedia('(hover: hover)').matches) {
      var torche = d.createElement('div'), tx = 0, ty = 0, px = 0, py = 0, actif = false; torche.className = 'vc-torche'; torche.setAttribute('aria-hidden', 'true'); d.body.append(torche);
      var suivre = function () { px += (tx - px) * (calme ? 1 : .22); py += (ty - py) * (calme ? 1 : .22); torche.style.transform = 'translate3d(' + px + 'px,' + py + 'px,0)'; if (Math.abs(tx - px) + Math.abs(ty - py) > .3) requestAnimationFrame(suivre); else actif = false; };
      addEventListener('pointermove', function (e) { if (e.pointerType !== 'mouse' || jour()) return; tx = e.clientX; ty = e.clientY; if (!torche.classList.contains('allumee')) { px = tx; py = ty; torche.classList.add('allumee'); } if (!actif) { actif = true; requestAnimationFrame(suivre); } }, { passive: true });
      r.addEventListener('mouseleave', function () { torche.classList.remove('allumee'); });
    }

    /* ----- Fenêtre de confirmation : remplace la petite fenêtre du navigateur ----- */
    d.querySelectorAll('[onclick*="confirm("],[onsubmit*="confirm("]').forEach(function (e) {
      ['onclick', 'onsubmit'].forEach(function (a) { var m = (e.getAttribute(a) || '').match(/confirm\('(.+?)'\)/); if (m) { e.removeAttribute(a); e[a] = null; e.setAttribute('data-confirm', m[1]); } });
    });
    function resume(e) { // rappelle quelle ligne va être supprimée
      var l = e.closest('tr'), dl = d.createElement('dl');
      function ligne(a, b) { if (!b || b === '—' || b === '-') return; var x = d.createElement('dt'), y = d.createElement('dd'); x.textContent = a; y.textContent = b.slice(0, 90); dl.append(x, y); }
      if (l) { var th = l.closest('table').querySelectorAll('thead th'); [].slice.call(l.cells, 0, -1).forEach(function (c, i) { if (dl.children.length < 6 && !c.querySelector('img,form,select')) ligne(th[i] ? th[i].innerText.trim() : '', c.innerText.trim().split('\n')[0]); }); }
      else { var c = e.closest('.sig-report-card, .booking-row, .card, .course-item'), h = c && c.querySelector('h3,h5,h6'); if (h) ligne('Élément', h.innerText.trim()); }
      return dl.children.length ? dl : null;
    }
    function demander(e, oui) {
      var q = e.getAttribute('data-confirm'), suppr = /^Supprimer/.test(q), b = d.createElement('dialog'); b.className = 'vc-dialogue';
      b.innerHTML = '<h2></h2><p></p><form method="dialog"><button class="btn btn-secondary vc-non" value="non" autofocus></button><button class="btn vc-oui danger" value="oui"></button></form>';
      b.querySelector('h2').textContent = 'Voulez-vous ' + q.charAt(0).toLowerCase() + q.slice(1);
      b.querySelector('p').textContent = suppr ? 'Cette action est définitive.' : 'Cette action sera enregistrée tout de suite.';
      b.querySelector('.vc-non').textContent = suppr ? 'Annuler' : 'Non, garder'; b.querySelector('.vc-oui').textContent = suppr ? 'Confirmer' : 'Oui, annuler';
      var s = resume(e); if (s) b.querySelector('h2').after(s);
      b.addEventListener('close', function () { var ok = b.returnValue === 'oui'; b.remove(); if (ok) oui(); else if (e.focus) e.focus(); });
      b.addEventListener('click', function (x) { if (x.target === b) b.close('non'); });
      d.body.append(b); b.showModal();
    }
    d.addEventListener('click', function (x) {
      var e = x.target.closest && x.target.closest('[data-confirm]:not(form)'); if (!e || e.vcOk) return;
      x.preventDefault(); x.stopImmediatePropagation(); demander(e, function () { e.vcOk = true; e.click(); e.vcOk = false; });
    }, true);
    d.addEventListener('submit', function (x) {
      var e = x.target; if (!e.matches('[data-confirm]') || e.vcOk) return;
      var b = x.submitter; x.preventDefault(); x.stopImmediatePropagation(); demander(e, function () { e.vcOk = true; e.requestSubmit(b || undefined); e.vcOk = false; });
    }, true);

    /* ----- Photo de profil : recadrée en carré et allégée avant l'envoi, donc une grande photo passe aussi ----- */
    var choix = d.getElementById('vc-photo');
    if (choix) choix.addEventListener('change', function () {
      var f = choix.files[0], err = d.getElementById('vc-photo-erreur'), img = new Image(); if (!f) return; err.textContent = '';
      img.onerror = function () { err.textContent = 'La photo doit être au format JPG, PNG ou WEBP.'; choix.value = ''; };
      img.onload = function () {
        var c = d.createElement('canvas'), t = Math.min(img.naturalWidth, img.naturalHeight); c.width = c.height = 480; var g = c.getContext('2d'); g.fillStyle = '#fff'; g.fillRect(0, 0, 480, 480);
        g.drawImage(img, (img.naturalWidth - t) / 2, (img.naturalHeight - t) / 2, t, t, 0, 0, 480, 480);
        c.toBlob(function (b) { var l = new DataTransfer(); l.items.add(new File([b], 'photo.jpg', { type: 'image/jpeg' })); choix.files = l.files; choix.form.submit(); }, 'image/jpeg', .9);
      };
      img.src = URL.createObjectURL(f);
    });

    /* ----- 4. Rond-point des services (accueil) ----- */
    var roue = d.querySelector('.vc-roue');
    if (roue) {
      var scene = roue.parentElement, pan = [].slice.call(roue.children), a = 0, but = 0, x0 = null, a0 = 0, bouge = false, lien = d.getElementById('vc-ouvrir');
      var devant = function () { var i = ((Math.round(-but / 60) % 6) + 6) % 6; pan.forEach(function (p, n) { p.classList.toggle('devant', n === i); p.tabIndex = n === i ? 0 : -1; }); lien.href = pan[i].href; };
      var pas = function () { a += (but - a) * (calme ? 1 : .11); roue.style.setProperty('--a', a + 'deg'); requestAnimationFrame(pas); };
      var tourner = function (n) { but = Math.round(but / 60) * 60 - n * 60; devant(); };
      scene.addEventListener('pointerdown', function (e) { x0 = e.clientX; a0 = but; bouge = false; });
      addEventListener('pointermove', function (e) { if (x0 === null) return; if (Math.abs(e.clientX - x0) > 6) { bouge = true; scene.classList.add('prise'); } but = a0 + (e.clientX - x0) * .28; });
      ['pointerup', 'pointercancel'].forEach(function (n) { addEventListener(n, function () { if (x0 === null) return; x0 = null; scene.classList.remove('prise'); but = Math.round(but / 60) * 60; devant(); }); });
      scene.addEventListener('dragstart', function (e) { e.preventDefault(); });
      scene.addEventListener('click', function (e) {
        var p = e.target.closest('.vc-panneau'); if (bouge) { e.preventDefault(); return; }
        if (p && !p.classList.contains('devant')) { e.preventDefault(); var n = pan.indexOf(p), i = ((Math.round(-but / 60) % 6) + 6) % 6, s = (n - i + 6) % 6; tourner(s > 3 ? s - 6 : s); }
      });
      d.querySelectorAll('[data-tour]').forEach(function (b) { b.onclick = function () { tourner(+b.dataset.tour); }; });
      addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') tourner(1); if (e.key === 'ArrowLeft') tourner(-1); });
      devant(); if (!calme) a = 200; pas();
    }
  });

  /* ----- 5. Graphiques (Chart.js) aux couleurs du logo ----- */
  addEventListener('load', graphiques);
  function graphiques() {
    var clair = r.classList.contains('jour');
    if (!window.Chart || !Chart.instances) return;
    var c = ['#2ECC71', clair ? '#0B3C5D' : '#ffffff', '#3d94c4', '#7DEBA9', '#9cc3d8', '#145a86'];
    Object.values(Chart.instances).forEach(function (g) {
      g.data.datasets.forEach(function (s, i) { var multi = Array.isArray(s.backgroundColor) || /pie|doughnut/.test(g.config.type); s.backgroundColor = multi ? s.data.map(function (_, n) { return c[n % 6]; }) : (g.config.type === 'line' ? 'rgba(46,204,113,.2)' : c[i]); s.borderColor = g.config.type === 'line' ? c[i] : (clair ? '#ffffff' : '#082a41'); });
      g.options.color = (clair ? '#17384c' : '#eaf5fb'); if (g.options.plugins && g.options.plugins.legend && g.options.plugins.legend.labels) g.options.plugins.legend.labels.color = (clair ? '#17384c' : '#eaf5fb');
      Object.values(g.options.scales || {}).forEach(function (s) { s.ticks = Object.assign({}, s.ticks, { color: clair ? '#476778' : '#b4cfdf' }); s.grid = Object.assign({}, s.grid, { color: 'rgba(125,190,225,.15)' }); });
      g.update('none');
    });
  }
  /* ----- Cloche : se ferme quand on clique ailleurs ----- */
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details.notif[open]').forEach(function (d) { if (!d.contains(e.target)) d.removeAttribute('open'); });
  });
  /* ----- Œil : afficher ou masquer le mot de passe (tous les champs password du site) ----- */
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[type=password]').forEach(function (champ) {
      var boite = document.createElement('div'), oeil = document.createElement('button');
      boite.className = 'vc-mdp';
      /* la marge du champ passe sur la boîte, pour que l'œil reste centré */
      ['mb-3', 'mb-4'].forEach(function (m) { if (champ.classList.contains(m)) { champ.classList.remove(m); boite.classList.add(m); } });
      champ.before(boite); boite.append(champ, oeil);
      oeil.type = 'button'; oeil.className = 'vc-oeil';
      oeil.innerHTML = '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="barre" d="M4 3l16 18"/></svg>';
      function montrer(oui) {
        champ.type = oui ? 'text' : 'password';
        oeil.classList.toggle('ouvert', oui);
        oeil.title = oui ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
        oeil.setAttribute('aria-label', oeil.title);
        if (window.vcLangue && vcLangue.active() !== 'fr') { oeil.title = vcLangue.traduire(oeil.title); oeil.setAttribute('aria-label', oeil.title); }
      }
      montrer(false);
      oeil.addEventListener('click', function () { montrer(champ.type === 'password'); champ.focus(); });
      /* à l'envoi le champ redevient masqué : le navigateur ne garde pas le mot de passe comme un texte */
      if (champ.form) champ.form.addEventListener('submit', function () { montrer(false); });
    });
  });
  /* ----- Cartes (événements, commerces) : un clic n'importe où sur la carte ouvre son bouton ----- */
  document.addEventListener('click', function (e) {
    var c = e.target.closest && e.target.closest('.course-item');
    if (!c || e.target.closest('a, button, input, select, form') || String(getSelection())) return;
    var lien = c.querySelector('a.btn[href]'); if (lien) lien.click();
  });
})();
