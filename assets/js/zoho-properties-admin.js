/**
 * ZOHO Properties Plugin Admin JavaScript
 */

jQuery(document).ready(function ($) {
  // Initialize admin functionality
  initAdminFunctions();

  function initAdminFunctions() {
    // Test connection functionality
    initTestConnection();

    // Sync properties functionality
    initSyncProperties();

    // Export/Import functionality
    initExportImport();

    // Settings validation
    initSettingsValidation();

    // Property management
    initPropertyManagement();

    // Color picker initialization
    initColorPicker();
  }

  /**
   * Initialize test connection functionality
   */
  function initTestConnection() {
    $("#testConnectionBtn").on("click", function () {
      var btn = $(this);
      var originalText = btn.html();

      btn
        .html('<i class="fas fa-spinner fa-spin"></i> Testing...')
        .prop("disabled", true);

      $.ajax({
        url: zoho_properties_admin.ajax_url,
        type: "POST",
        data: {
          action: "test_zoho_connection",
          nonce: zoho_properties_admin.nonce,
        },
        success: function (response) {
          if (response.success) {
            showAdminAlert(
              "success",
              "Connection successful! Your ZOHO API credentials are working correctly."
            );
          } else {
            showAdminAlert("error", "Connection failed: " + response.data);
          }
        },
        error: function () {
          showAdminAlert(
            "error",
            "An error occurred while testing the connection."
          );
        },
        complete: function () {
          btn.html(originalText).prop("disabled", false);
        },
      });
    });
  }

  /**
   * Initialize sync properties functionality
   */
  function initSyncProperties() {
    // Unbind any previous click handlers to prevent duplicates
    $("#syncPropertiesBtn").off("click");
    $("#syncPropertiesBtn").on("click", function () {
      console.log("SYNC BUTTON CLICKED - DEBUG VERSION");
      var btn = $(this);
      var originalText = btn.html();
      // Remove any previous error label
      $("#zoho-sync-error-label").remove();

      // Always check the DOM for checked checkboxes
      var checked = $("#zoho-stage-checkboxes input[type=checkbox]:checked");
      if (checked.length === 0) {
        btn.after(
          '<div id="zoho-sync-error-label" style="color:#b32d2e; margin-top:8px; font-weight:600;">Please select at least one stage filter before syncing.</div>'
        );
        btn.html(originalText).prop("disabled", false);
        console.log("NO FILTER SELECTED - NO REQUEST SENT");
        return false;
      }

      console.log("SENDING AJAX REQUEST TO ZOHO");
      btn
        .html('<i class="fas fa-spinner fa-spin"></i> Syncing...')
        .prop("disabled", true);

      $.ajax({
        url: zoho_properties_admin.ajax_url,
        type: "POST",
        data: {
          action: "sync_zoho_properties",
          nonce: zoho_properties_admin.nonce,
        },
        success: function (response) {
          if (response.success) {
            showAdminAlert("success", response.data.message);
            // Reload page to show updated data
            setTimeout(function () {
              location.reload();
            }, 2000);
          } else {
            showAdminAlert("error", "Sync failed: " + response.data);
          }
        },
        error: function () {
          showAdminAlert(
            "error",
            "An error occurred while syncing properties."
          );
        },
        complete: function () {
          btn.html(originalText).prop("disabled", false);
        },
      });
    });

    // Remove error label if user selects a filter
    $(document).on(
      "change",
      "#zoho-stage-checkboxes input[type=checkbox]",
      function () {
        var checked = $("#zoho-stage-checkboxes input[type=checkbox]:checked");
        if (checked.length > 0) {
          $("#zoho-sync-error-label").remove();
        }
      }
    );
  }

  /**
   * Initialize export/import functionality
   */
  function initExportImport() {
    // Export properties
    $("#exportPropertiesBtn").on("click", function () {
      var btn = $(this);
      var originalText = btn.html();

      btn
        .html('<i class="fas fa-spinner fa-spin"></i> Exporting...')
        .prop("disabled", true);

      // Create a temporary form to trigger download
      var form = $("<form>", {
        method: "POST",
        action: ajaxurl,
      })
        .append(
          $("<input>", {
            type: "hidden",
            name: "action",
            value: "export_zoho_properties",
          })
        )
        .append(
          $("<input>", {
            type: "hidden",
            name: "nonce",
            value: zoho_properties_admin.nonce,
          })
        );

      $("body").append(form);
      form.submit();
      form.remove();

      setTimeout(function () {
        btn.html(originalText).prop("disabled", false);
      }, 1000);
    });

    // Import properties
    $("#importForm").on("submit", function (e) {
      e.preventDefault();

      var form = $(this);
      var submitBtn = form.find('button[type="submit"]');
      var originalText = submitBtn.html();

      var formData = new FormData(this);
      formData.append("action", "import_zoho_properties");
      formData.append("nonce", zoho_properties_admin.nonce);

      submitBtn
        .html('<i class="fas fa-spinner fa-spin"></i> Importing...')
        .prop("disabled", true);

      $.ajax({
        url: ajaxurl,
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
          if (response.success) {
            showAdminAlert("success", response.data.message);
            setTimeout(function () {
              location.reload();
            }, 2000);
          } else {
            showAdminAlert("error", "Import failed: " + response.data);
          }
        },
        error: function () {
          showAdminAlert("error", "An error occurred during import.");
        },
        complete: function () {
          submitBtn.html(originalText).prop("disabled", false);
        },
      });
    });
  }

  /**
   * Initialize settings validation
   */
  function initSettingsValidation() {
    // Validate required fields
    $("form").on("submit", function (e) {
      var form = $(this);
      var isValid = true;

      // Check required fields
      form.find("[required]").each(function () {
        if (!$(this).val().trim()) {
          $(this).addClass("is-invalid");
          isValid = false;
        } else {
          $(this).removeClass("is-invalid");
        }
      });

      // Validate email fields
      form.find('input[type="email"]').each(function () {
        var email = $(this).val();
        if (email && !isValidEmail(email)) {
          $(this).addClass("is-invalid");
          isValid = false;
        }
      });

      if (!isValid) {
        e.preventDefault();
        showAdminAlert(
          "error",
          "Please fill in all required fields correctly."
        );
      }
    });

    // Real-time validation
    $("input[required]").on("blur", function () {
      if (!$(this).val().trim()) {
        $(this).addClass("is-invalid");
      } else {
        $(this).removeClass("is-invalid");
      }
    });

    $('input[type="email"]').on("blur", function () {
      var email = $(this).val();
      if (email && !isValidEmail(email)) {
        $(this).addClass("is-invalid");
      } else {
        $(this).removeClass("is-invalid");
      }
    });
  }

  /**
   * Initialize property management
   */
  function initPropertyManagement() {
    // View property details
    $(".view-property-btn").on("click", function () {
      var propertyId = $(this).data("property-id");

      // You can implement a modal or redirect to property details page
      window.open(
        "?page=zoho-properties&action=view&id=" + propertyId,
        "_blank"
      );
    });

    // Delete property
    $(".delete-property-btn").on("click", function () {
      var propertyId = $(this).data("property-id");
      var propertyName = $(this).data("property-name");

      if (
        confirm(
          'Are you sure you want to delete "' +
            propertyName +
            '"? This action cannot be undone.'
        )
      ) {
        var btn = $(this);
        var originalText = btn.html();

        btn
          .html('<i class="fas fa-spinner fa-spin"></i> Deleting...')
          .prop("disabled", true);

        $.ajax({
          url: zoho_properties_admin.ajax_url,
          type: "POST",
          data: {
            action: "delete_property",
            nonce: zoho_properties_admin.nonce,
            property_id: propertyId,
          },
          success: function (response) {
            if (response.success) {
              showAdminAlert("success", "Property deleted successfully.");
              btn.closest("tr").fadeOut();
            } else {
              showAdminAlert("error", "Delete failed: " + response.data);
            }
          },
          error: function () {
            showAdminAlert(
              "error",
              "An error occurred while deleting the property."
            );
          },
          complete: function () {
            btn.html(originalText).prop("disabled", false);
          },
        });
      }
    });

    // Bulk actions
    $("#bulk-action-selector").on("change", function () {
      var action = $(this).val();
      var checkedBoxes = $(".property-checkbox:checked");

      if (action && checkedBoxes.length > 0) {
        if (
          confirm(
            "Are you sure you want to perform this action on " +
              checkedBoxes.length +
              " properties?"
          )
        ) {
          performBulkAction(action, checkedBoxes);
        }
      }
    });
  }

  /**
   * Initialize color picker
   */
  function initColorPicker() {
    if ($.fn.wpColorPicker) {
      $(".zoho-color-picker").wpColorPicker({
        change: function (event, ui) {
          // You can add custom logic here when color changes
          console.log("Color changed to:", ui.color.toString());
        },
      });
    }
  }

  /**
   * Perform bulk action
   */
  function performBulkAction(action, checkedBoxes) {
    var propertyIds = [];
    checkedBoxes.each(function () {
      propertyIds.push($(this).val());
    });

    $.ajax({
      url: zoho_properties_admin.ajax_url,
      type: "POST",
      data: {
        action: "bulk_action_properties",
        nonce: zoho_properties_admin.nonce,
        bulk_action: action,
        property_ids: propertyIds,
      },
      success: function (response) {
        if (response.success) {
          showAdminAlert("success", response.data.message);
          location.reload();
        } else {
          showAdminAlert("error", "Bulk action failed: " + response.data);
        }
      },
      error: function () {
        showAdminAlert(
          "error",
          "An error occurred while performing the bulk action."
        );
      },
    });
  }

  /**
   * Show admin alert message
   */
  function showAdminAlert(type, message) {
    // Remove existing alerts
    $(".zoho-admin-alert").remove();

    var alertClass = "notice-" + (type === "error" ? "error" : "success");
    var alertHtml = `
            <div class="zoho-admin-alert notice ${alertClass} is-dismissible">
                <p>${message}</p>
                <button type="button" class="notice-dismiss">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `;

    // Add alert to the top of the page
    $(".wrap").prepend(alertHtml);

    // Auto-dismiss after 5 seconds
    setTimeout(function () {
      $(".zoho-admin-alert").fadeOut();
    }, 5000);
  }

  /**
   * Validate email format
   */
  function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  /**
   * Initialize tooltips and other UI enhancements
   */
  function initUIEnhancements() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();

    // Initialize popovers
    $('[data-bs-toggle="popover"]').popover();

    // Initialize datepickers
    $(".datepicker").datepicker({
      format: "yyyy-mm-dd",
      autoclose: true,
      todayHighlight: true,
    });

    // Initialize select2 for better dropdowns
    if ($.fn.select2) {
      $(".select2").select2({
        placeholder: "Select an option",
        allowClear: true,
      });
    }
  }

  /**
   * Initialize data tables
   */
  function initDataTables() {
    if ($.fn.DataTable) {
      $(".zoho-properties-table").DataTable({
        responsive: true,
        pageLength: 25,
        order: [[0, "desc"]],
        language: {
          search: "Search properties:",
          lengthMenu: "Show _MENU_ properties per page",
          info: "Showing _START_ to _END_ of _TOTAL_ properties",
          paginate: {
            first: "First",
            last: "Last",
            next: "Next",
            previous: "Previous",
          },
        },
      });
    }
  }

  /**
   * Initialize charts and statistics
   */
  function initCharts() {
    // You can add chart initialization here if needed
    // Example: Chart.js, Highcharts, etc.
  }

  // Initialize UI enhancements
  initUIEnhancements();

  // Initialize data tables
  initDataTables();

  // Initialize charts
  initCharts();

  // Handle notice dismiss
  $(document).on("click", ".notice-dismiss", function () {
    $(this).closest(".notice").fadeOut();
  });

  // Handle form field changes
  $("input, select, textarea").on("change", function () {
    // Mark form as changed
    $(this).closest("form").addClass("form-changed");
  });

  // Warn before leaving page if form is changed
  $(window).on("beforeunload", function () {
    if ($(".form-changed").length > 0) {
      return "You have unsaved changes. Are you sure you want to leave?";
    }
  });

  // Save form changes
  $("form").on("submit", function () {
    $(this).removeClass("form-changed");
  });

  // Auto-save functionality (optional)
  var autoSaveTimer;
  $("input, select, textarea").on("input", function () {
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(function () {
      // Implement auto-save functionality here
      console.log("Auto-saving...");
    }, 2000);
  });

  // Sync Properties
  $("#syncPropertiesBtn").on("click", function () {
    var btn = $(this);
    var originalText = btn.html();

    btn
      .prop("disabled", true)
      .html('<i class="fas fa-spinner fa-spin"></i> Syncing...');
    $("#syncStatus").show();
    $("#syncResult").hide();

    $.ajax({
      url: zoho_properties_admin.ajax_url,
      type: "POST",
      data: {
        action: "fetch_zoho_properties",
        nonce: zoho_properties_admin.nonce,
      },
      success: function (response) {
        if (response.success) {
          $("#syncResult")
            .html(
              '<div class="notice notice-success"><p>' +
                response.data +
                "</p></div>"
            )
            .show();
          // Reload the page to show updated data
          setTimeout(function () {
            location.reload();
          }, 2000);
        } else {
          $("#syncResult")
            .html(
              '<div class="notice notice-error"><p>Error: ' +
                response.data +
                "</p></div>"
            )
            .show();
        }
      },
      error: function () {
        $("#syncResult")
          .html(
            '<div class="notice notice-error"><p>An error occurred while syncing properties.</p></div>'
          )
          .show();
      },
      complete: function () {
        btn.prop("disabled", false).html(originalText);
        $("#syncStatus").hide();
      },
    });
  });

  // Clear All Data
  $("#clearAllDataBtn").on("click", function () {
    if (
      confirm(
        "Are you sure you want to clear all synced properties data? This action cannot be undone."
      )
    ) {
      var btn = $(this);
      var originalText = btn.html();

      btn
        .prop("disabled", true)
        .html('<i class="fas fa-spinner fa-spin"></i> Clearing...');
      $("#syncStatus").show();
      $("#syncResult").hide();

      $.ajax({
        url: zoho_properties_admin.ajax_url,
        type: "POST",
        data: {
          action: "clear_zoho_properties",
          nonce: zoho_properties_admin.nonce,
        },
        success: function (response) {
          if (response.success) {
            $("#syncResult")
              .html(
                '<div class="notice notice-success"><p>' +
                  response.data.message +
                  "</p></div>"
              )
              .show();
            // Reload the page to show empty table
            setTimeout(function () {
              location.reload();
            }, 2000);
          } else {
            $("#syncResult")
              .html(
                '<div class="notice notice-error"><p>Error: ' +
                  response.data +
                  "</p></div>"
              )
              .show();
          }
        },
        error: function () {
          $("#syncResult")
            .html(
              '<div class="notice notice-error"><p>An error occurred while clearing data.</p></div>'
            )
            .show();
        },
        complete: function () {
          btn.prop("disabled", false).html(originalText);
          $("#syncStatus").hide();
        },
      });
    }
  });
});
