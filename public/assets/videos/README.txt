Babuka - Restaurant & Fast Food HTML Template
Video assets
-------------------------------------------------------------------------------

babuka-film.webm
    A placeholder clip, included so the film player works out of the box in the
    demo. It is not real restaurant footage - replace it before you go live.

Replacing it with your own film
-------------------------------------------------------------------------------

1.  Put your file in this folder, e.g. assets/videos/my-film.mp4

2.  Update the <source> inside the film player near the bottom of index.html.
    Listing an MP4 (H.264) first gives you the widest device support, with WebM
    as a fallback:

        <video data-bb-video-player controls playsinline preload="none"
               poster="assets/images/babuka-film-poster.jpg">
          <source src="assets/videos/my-film.mp4"  type="video/mp4">
          <source src="assets/videos/my-film.webm" type="video/webm">
        </video>

3.  Replace assets/images/babuka-film-poster.jpg with a still from your own
    film. It is what visitors see before they press play, so it is worth
    exporting a frame you are happy with rather than leaving the placeholder.

Notes
-------------------------------------------------------------------------------

*   preload="none" keeps the video off the wire until a visitor actually opens
    the player, so it costs nothing on first page load. Keep it that way unless
    you have a reason not to.

*   The player is opened by any element carrying the data-bb-video-open
    attribute, so you can add a second trigger anywhere on the page without
    touching the JavaScript.
