/**
 * Copyright (c) Meta Platforms, Inc. and affiliates.
 * All rights reserved.
 *
 * This source code is licensed under the BSD-style license found in the
 * LICENSE file in the root directory of this source tree. An additional grant
 * of patent rights can be found in the PATENTS file in the code directory.
 */

define(['jquery'], function(jQuery) {
    'use strict';
    const ajaxify = function (url, storeId) {
      return url + '?isAjax=true&storeId=' + storeId;
    };
    const ajaxParam = function (params) {
        if (window.FORM_KEY) {
            params.form_key = window.FORM_KEY;
        }
        return params;
    };
    return {
        getStoreId: function() {
            const storeId = window.facebookBusinessExtensionConfig.storeId;
            const websiteId = window.facebookBusinessExtensionConfig.websiteId;
            if (!storeId && !websiteId ) { // User is on the 'default config'
                return window.facebookBusinessExtensionConfig.defaultStoreId;
            }
            if (websiteId) { // Skip if user is on the website scope
                return '';
            }
            return storeId;
        },
        startFBEInstallsProcess: function() {
          const storeId = this.getStoreId();
          const url = window.facebookBusinessExtensionConfig.updateInstalledMBEConfig;
          // Template overrides from earlier releases do not pass this URL
          if (!storeId || String(storeId) === '0' || !url) {
                return;
          }
          jQuery.ajax({
            type: 'post',
            url: ajaxify(url, storeId),
            async : true,
            data: ajaxParam({}),
            success: function onSuccess(data, _textStatus, _jqXHR) {
              if (data.success && data.saved) {
                console.log("Successfully updated FBEInstalls data.");
              } else {
                console.log("There was an issue with updating the FBEInstalls data. Check the admin logs for more information.");
              }
            },
            error: function () {
              console.error("There was an issue with updating the FBEInstalls data. Check the admin logs for more information.");
            }
          });
        }
    }
});
