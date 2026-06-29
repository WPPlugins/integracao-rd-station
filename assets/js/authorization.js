(function RDStationIntegration() {
  var SERVER_ORIGIN = 'https://wp.rd.services';
  var CLIENT_ID = 'c9d14ec8-2671-404e-b337-ebae63906a8b';
  var REDIRECT_URL = 'https://wp.rd.services/prod/oauth/callback';
  var AUTHENTICATION_ENDPOINT = 'https://api.rd.services/auth/dialog';
  var newWindowInstance = null;
  var settings;

  function oauthIntegration(message) {
    if (message.origin === SERVER_ORIGIN) {
      persist(message);

      if (newWindowInstance) {
        newWindowInstance.close();
      }
    }
  }

  function bindConnectButton() {
    var button = document.querySelector('.rd-oauth-integration');
    button.addEventListener('click', function () {
      newWindowInstance = window.open(AUTHENTICATION_ENDPOINT + '?client_id=' + CLIENT_ID + '&;redirect_url=' + REDIRECT_URL, '_blank')
    })
  }

  function bindDisconnectButton() {
    var disconnectButton = document.querySelector('.rd-oauth-disconnect');

    disconnectButton.addEventListener('click', function() {
      jQuery.ajax({
        method: "POST",
        url: ajaxurl,
        data: rdsmBuildAjaxData('disconnectOauth'),
        success: function() {
          settings.displayDisconnectedAccountElements();
        }
      });
    })
  }

  function listenForMessage() {
    window.addEventListener('message', oauthIntegration);
  }

  function persist(message) {
    jQuery(document).ready(function () {
      var tokens = JSON.parse(message.data);

      jQuery.ajax({
        method: "POST",
        url: ajaxurl,
        data: rdsmBuildAjaxData('persistTokens', {
          accessToken: tokens.accessToken,
          refreshToken: tokens.refreshToken
        }),
        success: function() {
          settings.displayConnectedAccountElements();
          persistLegacyTokens(tokens.accessToken)
        }
      });
    });
  }

  function setupSettings() {
    settings = new RDSMGeneralSettings();
    settings.toggleElementsDisplay();
  }

  function init() {
    setupSettings();
    bindConnectButton();
    bindDisconnectButton();
    listenForMessage();
  }

  window.addEventListener('DOMContentLoaded', init);
})();
