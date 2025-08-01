/**
 * ZOHO Properties Plugin Frontend JavaScript
 */

jQuery(document).ready(function ($) {
  // Initialize the plugin
  initZohoProperties();

  function initZohoProperties() {
    // Load more properties functionality
    initLoadMore();

    // Property modal functionality
    initPropertyModal();

    // Contact form functionality
    initContactForms();

    // Property filtering
    initPropertyFiltering();

    // Lazy loading for images
    initLazyLoading();
  }

  /**
   * Initialize load more functionality
   */
  function initLoadMore() {
    $("#load-more-properties").on("click", function () {
      var btn = $(this);
      var originalText = btn.html();
      var currentPage = parseInt(btn.data("page") || 1);
      var nextPage = currentPage + 1;

      btn
        .html('<i class="fas fa-spinner fa-spin"></i> Loading...')
        .prop("disabled", true);

      $.ajax({
        url: zoho_properties_ajax.ajax_url,
        type: "POST",
        data: {
          action: "load_more_properties",
          nonce: zoho_properties_ajax.nonce,
          page: nextPage,
        },
        success: function (response) {
          if (response.success && response.data.properties.length > 0) {
            // Append new properties to the grid
            var propertiesHtml = "";
            response.data.properties.forEach(function (property) {
              propertiesHtml += generatePropertyCard(property);
            });

            $("#zoho-properties-grid").append(propertiesHtml);
            btn.data("page", nextPage);

            // If no more properties, hide the button
            if (response.data.properties.length < 12) {
              btn.hide();
            }
          } else {
            btn.hide();
            if (response.data && response.data.message) {
              showAlert("info", response.data.message);
            }
          }
        },
        error: function () {
          showAlert(
            "error",
            "An error occurred while loading more properties."
          );
        },
        complete: function () {
          btn.html(originalText).prop("disabled", false);
        },
      });
    });
  }

  /**
   * Initialize property modal functionality
   */
  function initPropertyModal() {
    // Handle view property button clicks
    $(document).on("click", ".view-property-btn", function (e) {
      e.preventDefault();

      var propertyId = $(this).data("property-id");
      var modal = $("#propertyModal");
      var modalBody = $("#propertyModalBody");

      // Show loading state
      modalBody.html(
        '<div class="text-center"><i class="fas fa-spinner fa-spin fa-3x"></i><p>Loading property details...</p></div>'
      );
      modal.modal("show");

      // Load property details
      $.ajax({
        url: zoho_properties_ajax.ajax_url,
        type: "POST",
        data: {
          action: "get_property_details",
          nonce: zoho_properties_ajax.nonce,
          property_id: propertyId,
        },
        success: function (response) {
          if (response.success) {
            modalBody.html(generatePropertyModalContent(response.data));
            $("#propertyModalLabel").text(response.data.property_name);
          } else {
            modalBody.html(
              '<div class="alert alert-danger">Error loading property details.</div>'
            );
          }
        },
        error: function () {
          modalBody.html(
            '<div class="alert alert-danger">An error occurred while loading property details.</div>'
          );
        },
      });
    });

    // Handle contact button clicks
    $(document).on("click", ".contact-btn", function (e) {
      e.preventDefault();

      var propertyId = $(this).data("property-id");
      var propertyName = $(this)
        .closest(".zoho-property-card")
        .find(".property-title a")
        .text();

      // Set property info in contact form
      $('#contactPropertyForm input[name="property_id"]').val(propertyId);
      $('#contactPropertyForm input[name="property_name"]').val(propertyName);

      // Show contact modal
      $("#contactModal").modal("show");
    });
  }

  /**
   * Initialize contact forms
   */
  function initContactForms() {
    // Handle contact form submission
    $("#contactPropertyForm").on("submit", function (e) {
      e.preventDefault();

      var form = $(this);
      var submitBtn = form.find('button[type="submit"]');
      var originalText = submitBtn.html();

      // Validate form
      if (!validateContactForm(form)) {
        return;
      }

      submitBtn
        .html('<i class="fas fa-spinner fa-spin"></i> Sending...')
        .prop("disabled", true);

      $.ajax({
        url: zoho_properties_ajax.ajax_url,
        type: "POST",
        data: {
          action: "submit_property_inquiry",
          nonce: zoho_properties_ajax.nonce,
          form_data: form.serialize(),
        },
        success: function (response) {
          if (response.success) {
            showAlert(
              "success",
              "Thank you! Your inquiry has been sent successfully."
            );
            form[0].reset();
            $("#contactModal").modal("hide");
          } else {
            showAlert("error", "Error: " + response.data);
          }
        },
        error: function () {
          showAlert("error", "An error occurred. Please try again.");
        },
        complete: function () {
          submitBtn.html(originalText).prop("disabled", false);
        },
      });
    });
  }

  /**
   * Initialize property filtering
   */
  function initPropertyFiltering() {
    // Filter by property type
    $(".property-type-filter").on("change", function () {
      var selectedType = $(this).val();
      filterProperties();
    });

    // Filter by location
    $(".property-location-filter").on("change", function () {
      var selectedLocation = $(this).val();
      filterProperties();
    });

    // Filter by price range
    $(".price-range-filter").on("change", function () {
      filterProperties();
    });

    // Clear filters
    $(".clear-filters").on("click", function (e) {
      e.preventDefault();
      $(".property-filter").val("");
      filterProperties();
    });
  }

  /**
   * Filter properties based on selected criteria
   */
  function filterProperties() {
    var filters = {
      type: $(".property-type-filter").val(),
      location: $(".property-location-filter").val(),
      price_min: $(".price-min-filter").val(),
      price_max: $(".price-max-filter").val(),
    };

    // Show loading state
    $("#zoho-properties-grid").addClass("loading");

    $.ajax({
      url: zoho_properties_ajax.ajax_url,
      type: "POST",
      data: {
        action: "filter_properties",
        nonce: zoho_properties_ajax.nonce,
        filters: filters,
      },
      success: function (response) {
        if (response.success) {
          updatePropertiesGrid(response.data.properties);
        } else {
          showAlert("error", "Error filtering properties.");
        }
      },
      error: function () {
        showAlert("error", "An error occurred while filtering properties.");
      },
      complete: function () {
        $("#zoho-properties-grid").removeClass("loading");
      },
    });
  }

  /**
   * Initialize lazy loading for images
   */
  function initLazyLoading() {
    // Simple lazy loading for property images
    $(".property-image img").each(function () {
      var img = $(this);
      var src = img.data("src");

      if (src) {
        img.attr("src", src).removeAttr("data-src");
      }
    });
  }

  /**
   * Generate property card HTML
   */
  function generatePropertyCard(property) {
    return `
            <div class="col-lg-4 col-md-6 col-sm-12 mb-4">
                <div class="zoho-property-card">
                    <div class="property-image">
                        ${
                          property.image_url
                            ? `<img src="${property.image_url}" alt="${property.property_name}" class="img-fluid">`
                            : `<div class="no-image"><i class="fas fa-building"></i></div>`
                        }
                        ${
                          property.status
                            ? `<span class="property-status ${property.status.toLowerCase()}">${
                                property.status
                              }</span>`
                            : ""
                        }
                    </div>
                    
                    <div class="property-content">
                        <h3 class="property-title">
                            <a href="#" class="property-link" data-property-id="${
                              property.property_id
                            }">
                                ${property.property_name}
                            </a>
                        </h3>
                        
                        <div class="property-meta">
                            ${
                              property.property_type
                                ? `<span class="property-type"><i class="fas fa-home"></i>${property.property_type}</span>`
                                : ""
                            }
                            ${
                              property.location
                                ? `<span class="property-location"><i class="fas fa-map-marker-alt"></i>${property.location}</span>`
                                : ""
                            }
                        </div>
                        
                        ${
                          property.price
                            ? `<div class="property-price"><span class="price-amount">$${parseFloat(
                                property.price
                              ).toLocaleString()}</span></div>`
                            : ""
                        }
                        
                        ${
                          property.description
                            ? `<div class="property-description">${property.description.substring(
                                0,
                                100
                              )}...</div>`
                            : ""
                        }
                        
                        <div class="property-actions">
                            <button class="btn btn-primary btn-sm view-property-btn" data-property-id="${
                              property.property_id
                            }">
                                <i class="fas fa-eye"></i> View Details
                            </button>
                            <button class="btn btn-outline-primary btn-sm contact-btn" data-property-id="${
                              property.property_id
                            }">
                                <i class="fas fa-envelope"></i> Contact
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
  }

  /**
   * Generate property modal content
   */
  function generatePropertyModalContent(property) {
    return `
            <div class="row">
                <div class="col-md-6">
                    ${
                      property.image_url
                        ? `<img src="${property.image_url}" alt="${property.property_name}" class="img-fluid">`
                        : `<div class="no-image-placeholder"><i class="fas fa-building"></i><p>No image available</p></div>`
                    }
                </div>
                <div class="col-md-6">
                    <h3>${property.property_name}</h3>
                    <div class="property-meta-info">
                        ${
                          property.property_type
                            ? `<p><strong>Type:</strong> ${property.property_type}</p>`
                            : ""
                        }
                        ${
                          property.location
                            ? `<p><strong>Location:</strong> ${property.location}</p>`
                            : ""
                        }
                        ${
                          property.price
                            ? `<p><strong>Price:</strong> $${parseFloat(
                                property.price
                              ).toLocaleString()}</p>`
                            : ""
                        }
                        ${
                          property.status
                            ? `<p><strong>Status:</strong> <span class="status-${property.status.toLowerCase()}">${
                                property.status
                              }</span></p>`
                            : ""
                        }
                    </div>
                    ${
                      property.description
                        ? `<div class="property-description"><p>${property.description}</p></div>`
                        : ""
                    }
                </div>
            </div>
        `;
  }

  /**
   * Update properties grid with new data
   */
  function updatePropertiesGrid(properties) {
    var grid = $("#zoho-properties-grid");

    if (properties.length === 0) {
      grid.html(
        '<div class="col-12"><div class="alert alert-info">No properties found matching your criteria.</div></div>'
      );
    } else {
      var html = "";
      properties.forEach(function (property) {
        html += generatePropertyCard(property);
      });
      grid.html(html);
    }
  }

  /**
   * Validate contact form
   */
  function validateContactForm(form) {
    var isValid = true;
    var requiredFields = ["contact_name", "contact_email"];

    requiredFields.forEach(function (field) {
      var input = form.find('[name="' + field + '"]');
      if (!input.val().trim()) {
        input.addClass("is-invalid");
        isValid = false;
      } else {
        input.removeClass("is-invalid");
      }
    });

    // Validate email
    var email = form.find('[name="contact_email"]');
    if (email.val() && !isValidEmail(email.val())) {
      email.addClass("is-invalid");
      isValid = false;
    }

    return isValid;
  }

  /**
   * Validate email format
   */
  function isValidEmail(email) {
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  /**
   * Show alert message
   */
  function showAlert(type, message) {
    var alertClass = "alert-" + type;
    var alertHtml = `
            <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;

    // Remove existing alerts
    $(".alert").remove();

    // Add new alert
    $(".zoho-properties-container").prepend(alertHtml);

    // Auto-dismiss after 5 seconds
    setTimeout(function () {
      $(".alert").fadeOut();
    }, 5000);
  }

  /**
   * Smooth scroll to element
   */
  function smoothScrollTo(element) {
    $("html, body").animate(
      {
        scrollTop: $(element).offset().top - 100,
      },
      800
    );
  }

  // Handle property link clicks
  $(document).on("click", ".property-link", function (e) {
    e.preventDefault();
    var propertyId = $(this).data("property-id");

    // You can implement custom property detail page navigation here
    // For now, we'll just trigger the modal
    $(this).closest(".zoho-property-card").find(".view-property-btn").click();
  });

  // Handle contact property button in modal
  $("#contactPropertyBtn").on("click", function () {
    var propertyId = $("#propertyModal").data("property-id");
    var propertyName = $("#propertyModalLabel").text();

    // Set property info in contact form
    $('#contactPropertyForm input[name="property_id"]').val(propertyId);
    $('#contactPropertyForm input[name="property_name"]').val(propertyName);

    // Hide property modal and show contact modal
    $("#propertyModal").modal("hide");
    setTimeout(function () {
      $("#contactModal").modal("show");
    }, 300);
  });

  // Initialize tooltips
  $('[data-bs-toggle="tooltip"]').tooltip();

  // Initialize popovers
  $('[data-bs-toggle="popover"]').popover();
});
