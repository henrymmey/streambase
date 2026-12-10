(function () {
    "use strict";

    var video = document.getElementById("stream-player");
    var status = document.getElementById("player-status");
    var statusText = document.getElementById("player-status-text");
    var hlsUrl = video ? video.dataset.hlsUrl : "";
    var hls = null;
    var networkRetryCount = 0;
    var mediaRetryCount = 0;
    var retryTimer = null;
    var disposed = false;

    function setStatus(state, message) {
        status.dataset.state = state;
        statusText.textContent = message;
    }

    function clearRetryTimer() {
        if (retryTimer !== null) {
            window.clearTimeout(retryTimer);
            retryTimer = null;
        }
    }

    function dispose() {
        disposed = true;
        clearRetryTimer();
        if (hls !== null) {
            hls.destroy();
            hls = null;
        }
        if (video !== null) {
            video.removeAttribute("src");
            video.load();
        }
    }

    function showOffline() {
        clearRetryTimer();
        if (hls !== null) {
            hls.destroy();
            hls = null;
        }
        setStatus("offline", "The stream is offline or unavailable.");
    }

    function retryNetworkLoad(instance) {
        networkRetryCount += 1;
        if (networkRetryCount > 3) {
            showOffline();
            return;
        }

        setStatus("loading", "Reconnecting to the stream…");
        clearRetryTimer();
        retryTimer = window.setTimeout(function () {
            if (!disposed) {
                instance.startLoad();
            }
        }, 3000);
    }

    function handleHlsError(event, data) {
        if (!data.fatal) {
            return;
        }

        if (data.type === Hls.ErrorTypes.NETWORK_ERROR) {
            retryNetworkLoad(hls);
            return;
        }

        if (data.type === Hls.ErrorTypes.MEDIA_ERROR && mediaRetryCount < 1) {
            mediaRetryCount += 1;
            setStatus("loading", "Recovering playback…");
            hls.recoverMediaError();
            return;
        }

        showOffline();
        setStatus("error", "Playback could not start. Reload the page to try again.");
    }

    function startNativeHls() {
        video.src = hlsUrl;
        video.load();

        video.addEventListener("playing", function () {
            setStatus("live", "Live");
        });
        video.addEventListener("waiting", function () {
            setStatus("loading", "Loading stream…");
        });
        video.addEventListener("error", function () {
            showOffline();
            setStatus("error", "Playback could not start. Reload the page to try again.");
        });
    }

    function startHlsJs() {
        hls = new Hls({
            enableWorker: true,
            maxBufferLength: 30,
            manifestLoadingMaxRetry: 3,
            manifestLoadingRetryDelay: 3000,
            manifestLoadingMaxRetryTimeout: 20000
        });

        hls.on(Hls.Events.ERROR, handleHlsError);
        hls.on(Hls.Events.MANIFEST_PARSED, function () {
            setStatus("loading", "Starting stream…");
        });
        hls.attachMedia(video);
        hls.loadSource(hlsUrl);

        video.addEventListener("playing", function () {
            networkRetryCount = 0;
            mediaRetryCount = 0;
            setStatus("live", "Live");
        });
        video.addEventListener("waiting", function () {
            setStatus("loading", "Loading stream…");
        });
    }

    if (!video) {
        return;
    }

    setStatus("loading", "Loading stream…");

    if (video.canPlayType("application/vnd.apple.mpegurl")) {
        startNativeHls();
    } else if (typeof Hls !== "undefined" && Hls.isSupported()) {
        startHlsJs();
    } else {
        showOffline();
        setStatus("error", "This browser cannot play HLS. Try a current browser.");
    }

    window.addEventListener("pagehide", dispose);
}());
