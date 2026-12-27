/**
 * Modern Artist Profiles Pro - Frontend JavaScript
 * 
 * @package ModernArtistProfilesPro
 * @copyright 2024 Meacodes.com
 */

(function($) {
    'use strict';

    // Main Frontend Object
    var MAPPFrontend = {
        init: function() {
            this.bindEvents();
            this.initSmoothScrolling();
            this.initLazyLoading();
        },

        bindEvents: function() {
            // Load more functionality
            this.initLoadMore();
            
            // Smooth scrolling for donation button
            this.initDonationScroll();
            
            // Product grid reflow
            this.initProductGridReflow();
            
            // Image lazy loading
            this.initImageLazyLoading();
            
            // Social media links
            this.initSocialLinks();
        },

        initLoadMore: function() {
            $('.mapp-load-more').on('click', function(e) {
                e.preventDefault();
                
                var $button = $(this);
                var $container = $button.closest('.mapp-products-section, .mapp-posts-section');
                var type = $button.data('type');
                var artistId = $container.find('.mapp-products-grid, .mapp-posts-grid').data('artist');
                var currentPage = parseInt($button.data('page')) || 1;
                
                // Disable button and show loading
                $button.prop('disabled', true).text('Loading...');
                
                $.ajax({
                    url: mappAjax.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'mapp_load_more',
                        nonce: mappAjax.nonce,
                        type: type,
                        artist_id: artistId,
                        page: currentPage + 1
                    },
                    success: function(response) {
                        if (response.success) {
                            // Append new content
                            var $gridContainer;
                            if (type === 'products') {
                                $gridContainer = $container.find('.mapp-products-grid.woocommerce ul.products');
                            } else {
                                $gridContainer = $container.find('.mapp-posts-grid');
                            }
                            
                            $gridContainer.append(response.data.html);
                            
                            // Update button page
                            $button.data('page', currentPage + 1);
                            
                            // Hide button if no more items
                            if (!response.data.has_more) {
                                $button.hide();
                            }
                            
                            // Trigger reflow for products
                            if (type === 'products') {
                                MAPPFrontend.triggerProductGridReflow($gridContainer);
                            }
                            
                            // Reinitialize any new elements
                            MAPPFrontend.initNewElements($gridContainer);
                        } else {
                            console.error('Load more failed:', response.data);
                        }
                    },
                    error: function() {
                        console.error('Load more request failed');
                    },
                    complete: function() {
                        // Re-enable button
                        $button.prop('disabled', false).text('Load More ' + (type === 'products' ? 'Artwork' : 'Posts'));
                    }
                });
            });
        },

        initDonationScroll: function() {
            $('.mapp-donation-link-button').on('click', function(e) {
                e.preventDefault();
                
                var target = $(this).attr('href');
                if (target && target.startsWith('#')) {
                    var $targetElement = $(target);
                    if ($targetElement.length) {
                        $('html, body').animate({
                            scrollTop: $targetElement.offset().top - 100
                        }, 800);
                    }
                }
            });
        },

        initProductGridReflow: function() {
            // Trigger reflow when products are loaded
            $(document).on('mapp_products_loaded', function() {
                MAPPFrontend.triggerProductGridReflow();
            });
        },

        triggerProductGridReflow: function($container) {
            if (!$container) {
                $container = $('.mapp-products-grid.woocommerce ul.products');
            }
            
            if ($container.length) {
                // Force a reflow to ensure grid layout is properly applied
                $container[0].offsetHeight;
                
                // Add a small delay to ensure CSS is applied
                setTimeout(function() {
                    $container.css('display', 'grid');
                }, 10);
            }
        },

        initImageLazyLoading: function() {
            // Simple lazy loading for images
            if ('IntersectionObserver' in window) {
                var imageObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            var img = entry.target;
                            img.src = img.dataset.src;
                            img.classList.remove('lazy');
                            imageObserver.unobserve(img);
                        }
                    });
                });
                
                $('img[data-src]').each(function() {
                    imageObserver.observe(this);
                });
            }
        },

        initLazyLoading: function() {
            // Initialize lazy loading for new content
            this.initImageLazyLoading();
        },

        initNewElements: function($container) {
            // Initialize any new elements that were loaded
            if ($container.length) {
                // Reinitialize lazy loading for new images
                this.initLazyLoading();
                
                // Reinitialize any other plugins or functionality
                this.initSocialLinks($container);
            }
        },

        initSocialLinks: function($container) {
            // Initialize social media links
            var $links = $container ? $container.find('.mapp-social-link') : $('.mapp-social-link');
            
            $links.on('click', function(e) {
                var href = $(this).attr('href');
                if (href && href !== '#') {
                    // Track social link clicks if analytics is available
                    if (typeof gtag !== 'undefined') {
                        gtag('event', 'click', {
                            'event_category': 'Social Media',
                            'event_label': href
                        });
                    }
                }
            });
        },

        initSmoothScrolling: function() {
            // Smooth scrolling for all internal links
            $('a[href^="#"]').on('click', function(e) {
                var target = $(this).attr('href');
                if (target !== '#') {
                    var $targetElement = $(target);
                    if ($targetElement.length) {
                        e.preventDefault();
                        $('html, body').animate({
                            scrollTop: $targetElement.offset().top - 80
                        }, 600);
                    }
                }
            });
        },

        // Utility functions
        debounce: function(func, wait, immediate) {
            var timeout;
            return function() {
                var context = this, args = arguments;
                var later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                var callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func.apply(context, args);
            };
        },

        throttle: function(func, limit) {
            var inThrottle;
            return function() {
                var args = arguments;
                var context = this;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(function() {
                        inThrottle = false;
                    }, limit);
                }
            };
        },

        // Error handling
        handleError: function(error, context) {
            console.error('MAPP Error in ' + context + ':', error);
            
            // Show user-friendly error message
            var $errorContainer = $('<div class="mapp-error">An error occurred. Please try again.</div>');
            $('.mapp-artist-profile, .mapp-artists-archive').prepend($errorContainer);
            
            // Auto-hide error after 5 seconds
            setTimeout(function() {
                $errorContainer.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },

        // Loading states
        showLoading: function($element) {
            $element.addClass('mapp-loading');
        },

        hideLoading: function($element) {
            $element.removeClass('mapp-loading');
        },

        // Analytics tracking
        trackEvent: function(category, action, label) {
            if (typeof gtag !== 'undefined') {
                gtag('event', action, {
                    'event_category': category,
                    'event_label': label
                });
            }
        },

        // Performance monitoring
        measurePerformance: function(name, callback) {
            if ('performance' in window) {
                var start = performance.now();
                callback();
                var end = performance.now();
                console.log(name + ' took ' + (end - start) + ' milliseconds');
            } else {
                callback();
            }
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        MAPPFrontend.init();
    });

    // Make MAPPFrontend available globally
    window.MAPPFrontend = MAPPFrontend;

    // Expose some functions for external use
    window.MAPP = {
        loadMore: function(type, artistId, page) {
            // External API for loading more content
            var $button = $('.mapp-load-more[data-type="' + type + '"]');
            if ($button.length) {
                $button.trigger('click');
            }
        },
        
        scrollToDonation: function() {
            $('.mapp-donation-link-button').trigger('click');
        },
        
        trackEvent: function(category, action, label) {
            MAPPFrontend.trackEvent(category, action, label);
        }
    };

})(jQuery); 