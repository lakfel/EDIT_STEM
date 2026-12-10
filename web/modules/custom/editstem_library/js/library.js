(function (Drupal, once) {
  Drupal.behaviors.editstemGameFrame = {
    attach(context) {
      once('editstem-frame', '.game-frame-wrap iframe', context).forEach((frame) => {
        frame.addEventListener('load', () => frame.classList.add('is-loaded'));
      });
    },
  };
})(Drupal, once);
