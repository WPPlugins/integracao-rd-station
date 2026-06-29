/**
 * Monta payload AJAX admin com nonce dedicado por ação.
 *
 * @param {string} configKey Chave em rdsmAdmin.nonces.
 * @param {Object} extraData  Dados adicionais da requisição.
 * @return {Object}
 */
function rdsmBuildAjaxData(configKey, extraData) {
  if (!window.rdsmAdmin || !rdsmAdmin.nonces || !rdsmAdmin.nonces[configKey]) {
    throw new Error('RDSM: nonce não configurado para ' + configKey);
  }

  var config = rdsmAdmin.nonces[configKey];
  var data = extraData || {};

  data.action = config.action;
  data[config.nonce_key] = config.value;

  return data;
}
