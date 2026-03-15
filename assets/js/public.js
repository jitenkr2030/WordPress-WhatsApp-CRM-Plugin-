jQuery(document).ready(function($) {
    'use strict';

    // Global variables
    var wwcrm = {
        ajaxUrl: ww_crm_public.ajax_url,
        nonce: ww_crm_public.nonce,
        settings: ww_crm_public.settings
    };

    // Chat Widget Class
    function WhatsAppChatWidget(element, options) {
        this.element = element;
        this.options = $.extend({}, {
            position: wwcrm.settings.widget_position,
            primaryColor: wwcrm.settings.primary_color,
            textColor: wwcrm.settings.text_color,
            welcomeMessage: wwcrm.settings.welcome_message,
            autoCapture: wwcrm.settings.auto_capture
        }, options);
        
        this.isOpen = false;
        this.init();
    }

    WhatsAppChatWidget.prototype = {
        init: function() {
            this.createWidget();
            this.bindEvents();
            this.applyStyles();
        },

        createWidget: function() {
            var widget = $('<div class="ww-crm-chat-widget ' + this.options.position + '">' +
                '<button class="ww-crm-chat-button" aria-label="Chat with us on WhatsApp">' +
                    '<svg class="whatsapp-icon" viewBox="0 0 24 24">' +
                        '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893A11.821 11.821 0 0020.465 3.488"/>' +
                    '</svg>' +
                    '<span class="notification-badge" style="display: none;">1</span>' +
                '</button>' +
                '<div class="ww-crm-chat-box">' +
                    '<div class="ww-crm-chat-header">' +
                        '<div class="avatar">W</div>' +
                        '<div class="info">' +
                            '<div class="name">WhatsApp Support</div>' +
                            '<div class="status">Usually replies instantly</div>' +
                        '</div>' +
                        '<button class="close-button" aria-label="Close chat">&times;</button>' +
                    '</div>' +
                    '<div class="ww-crm-chat-body">' +
                        '<div class="ww-crm-welcome-message">' +
                            '<div class="message">' + this.options.welcomeMessage + '</div>' +
                            '<div class="ww-crm-quick-replies">' +
                                '<button class="ww-crm-quick-reply" data-message="I need help with a product">Product Help</button>' +
                                '<button class="ww-crm-quick-reply" data-message="I want to know about pricing">Pricing Info</button>' +
                                '<button class="ww-crm-quick-reply" data-message="I have a technical issue">Technical Support</button>' +
                            '</div>' +
                        '</div>' +
                        '<div class="ww-crm-typing-indicator">' +
                            '<div class="dot"></div>' +
                            '<div class="dot"></div>' +
                            '<div class="dot"></div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="ww-crm-chat-input-container">' +
                        '<div class="ww-crm-chat-input-wrapper">' +
                            '<textarea class="ww-crm-chat-input" placeholder="Type a message..." rows="1"></textarea>' +
                            '<button class="ww-crm-send-button" aria-label="Send message">' +
                                '<svg width="20" height="20" viewBox="0 0 24 24" fill="white">' +
                                    '<path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>' +
                                '</svg>' +
                            '</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>');

            this.element.append(widget);
            this.widget = widget;
        },

        bindEvents: function() {
            var self = this;

            // Chat button click
            this.widget.find('.ww-crm-chat-button').on('click', function() {
                self.toggle();
            });

            // Close button click
            this.widget.find('.close-button').on('click', function() {
                self.close();
            });

            // Send button click
            this.widget.find('.ww-crm-send-button').on('click', function() {
                self.sendMessage();
            });

            // Input enter key
            this.widget.find('.ww-crm-chat-input').on('keypress', function(e) {
                if (e.which === 13 && !e.shiftKey) {
                    e.preventDefault();
                    self.sendMessage();
                }
            });

            // Auto resize textarea
            this.widget.find('.ww-crm-chat-input').on('input', function() {
                this.style.height = 'auto';
                this.style.height = Math.min(this.scrollHeight, 100) + 'px';
            });

            // Quick reply buttons
            this.widget.find('.ww-crm-quick-reply').on('click', function() {
                var message = $(this).data('message');
                self.widget.find('.ww-crm-chat-input').val(message);
                self.sendMessage();
            });

            // Auto capture form submissions
            if (this.options.autoCapture) {
                this.initFormCapture();
            }
        },

        applyStyles: function() {
            // Apply custom colors
            var style = $('<style>' +
                '.ww-crm-chat-button { background: ' + this.options.primaryColor + '; }' +
                '.ww-crm-chat-header { background: linear-gradient(135deg, ' + this.options.primaryColor + ', ' + this.adjustColor(this.options.primaryColor, -20) + '); }' +
                '.ww-crm-send-button { background: ' + this.options.primaryColor + '; }' +
                '.ww-crm-quick-reply:hover { background: ' + this.options.primaryColor + '; border-color: ' + this.options.primaryColor + '; }' +
                '</style>');
            $('head').append(style);
        },

        toggle: function() {
            if (this.isOpen) {
                this.close();
            } else {
                this.open();
            }
        },

        open: function() {
            this.widget.find('.ww-crm-chat-box').addClass('open');
            this.isOpen = true;
            this.hideNotificationBadge();
            
            // Focus input
            setTimeout(function() {
                this.widget.find('.ww-crm-chat-input').focus();
            }.bind(this), 300);
        },

        close: function() {
            this.widget.find('.ww-crm-chat-box').removeClass('open');
            this.isOpen = false;
        },

        sendMessage: function() {
            var input = this.widget.find('.ww-crm-chat-input');
            var message = input.val().trim();
            
            if (!message) return;

            // Add message to chat
            this.addMessage(message, 'sent');
            
            // Clear input
            input.val('');
            input.css('height', 'auto');

            // Show typing indicator
            this.showTypingIndicator();

            // Send to server
            this.sendToServer(message);
        },

        addMessage: function(message, direction, showTime) {
            var messageHtml = '<div class="ww-crm-message ' + direction + '">' +
                '<div class="bubble">' + message + '</div>' +
                (showTime ? '<div class="time">' + new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) + '</div>' : '') +
                '</div>';

            var chatBody = this.widget.find('.ww-crm-chat-body');
            chatBody.append(messageHtml);
            chatBody.scrollTop(chatBody[0].scrollHeight);
        },

        sendToServer: function(message) {
            var self = this;
            
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ww_crm_send_message',
                    nonce: wwcrm.nonce,
                    message: message,
                    source: 'chat_widget'
                },
                success: function(response) {
                    self.hideTypingIndicator();
                    if (response.success) {
                        // Message sent successfully
                        console.log('Message sent to WhatsApp');
                    } else {
                        // Show error message
                        self.addMessage('Sorry, there was an error sending your message. Please try again.', 'received', true);
                    }
                },
                error: function() {
                    self.hideTypingIndicator();
                    self.addMessage('Sorry, there was an error sending your message. Please try again.', 'received', true);
                }
            });
        },

        showTypingIndicator: function() {
            this.widget.find('.ww-crm-typing-indicator').addClass('show');
            var chatBody = this.widget.find('.ww-crm-chat-body');
            chatBody.scrollTop(chatBody[0].scrollHeight);
        },

        hideTypingIndicator: function() {
            this.widget.find('.ww-crm-typing-indicator').removeClass('show');
        },

        showNotificationBadge: function() {
            this.widget.find('.notification-badge').show();
        },

        hideNotificationBadge: function() {
            this.widget.find('.notification-badge').hide();
        },

        initFormCapture: function() {
            var self = this;
            
            // Common form selectors
            var formSelectors = [
                'form[method="post"]',
                '.contact-form',
                '.wpcf7-form',
                '.nf-form',
                '.frm-form',
                '.gravity-form'
            ];

            $(document).on('submit', formSelectors.join(','), function() {
                var form = $(this);
                var formData = self.extractFormData(form);
                
                if (formData.name && formData.phone) {
                    self.captureLead(formData);
                }
            });
        },

        extractFormData: function(form) {
            var data = {};
            var name = '';
            var phone = '';
            var email = '';

            // Try to find common field names
            form.find('input, textarea, select').each(function() {
                var field = $(this);
                var fieldName = field.attr('name') || '';
                var fieldValue = field.val() || '';

                // Name fields
                if (/name|full_name|first_name|your_name/i.test(fieldName) && !name) {
                    name = fieldValue;
                }

                // Phone fields
                if (/phone|mobile|telephone|contact_phone/i.test(fieldName) && !phone) {
                    phone = fieldValue;
                }

                // Email fields
                if (/email|email_address/i.test(fieldName) && !email) {
                    email = fieldValue;
                }
            });

            return {
                name: name,
                phone: phone,
                email: email,
                source: 'contact_form',
                source_url: window.location.href
            };
        },

        captureLead: function(data) {
            $.ajax({
                url: wwcrm.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'ww_crm_save_lead',
                    nonce: wwcrm.nonce,
                    name: data.name,
                    phone: data.phone,
                    email: data.email,
                    source: data.source,
                    source_url: data.source_url
                }
            });
        },

        adjustColor: function(color, amount) {
            var num = parseInt(color.replace('#', ''), 16);
            var r = Math.max(0, Math.min(255, (num >> 16) + amount));
            var g = Math.max(0, Math.min(255, ((num >> 8) & 0x00FF) + amount));
            var b = Math.max(0, Math.min(255, (num & 0x0000FF) + amount));
            return '#' + ((r << 16) | (g << 8) | b).toString(16).padStart(6, '0');
        }
    };

    // Initialize chat widget
    function initChatWidget() {
        var widgetContainer = $('<div id="ww-crm-chat-widget-container"></div>');
        $('body').append(widgetContainer);
        
        new WhatsAppChatWidget(widgetContainer);
    }

    // Initialize on page load
    $(document).ready(function() {
        // Only initialize if WhatsApp API is configured
        if (wwcrm.settings.primary_color) {
            initChatWidget();
        }

        // Handle shortcode chat buttons
        $('.ww-crm-shortcode-button').on('click', function(e) {
            e.preventDefault();
            var phone = $(this).data('phone');
            var message = $(this).data('message') || '';
            
            var url = 'https://wa.me/' + phone.replace(/[^0-9]/g, '');
            if (message) {
                url += '?text=' + encodeURIComponent(message);
            }
            
            window.open(url, '_blank');
        });

        // Handle WhatsApp opt-in checkboxes
        $('.ww-crm-whatsapp-optin').on('change', function() {
            var checkbox = $(this);
            var form = checkbox.closest('form');
            
            if (checkbox.is(':checked')) {
                // Add WhatsApp opt-in data to form submission
                form.on('submit', function(e) {
                    var formData = {
                        name: '',
                        phone: '',
                        email: '',
                        message: '',
                        source: 'contact_form',
                        source_url: window.location.href,
                        whatsapp_optin: '1'
                    };

                    // Extract form data
                    form.find('input, textarea, select').each(function() {
                        var field = $(this);
                        var fieldName = field.attr('name') || '';
                        var fieldValue = field.val() || '';

                        if (/name|full_name|first_name/i.test(fieldName) && !formData.name) {
                            formData.name = fieldValue;
                        }
                        if (/phone|mobile|telephone/i.test(fieldName) && !formData.phone) {
                            formData.phone = fieldValue;
                        }
                        if (/email/i.test(fieldName) && !formData.email) {
                            formData.email = fieldValue;
                        }
                        if (/message|comments|inquiry/i.test(fieldName) && !formData.message) {
                            formData.message = fieldValue;
                        }
                    });

                    // Send lead data asynchronously
                    if (formData.name && formData.phone) {
                        $.ajax({
                            url: wwcrm.ajaxUrl,
                            type: 'POST',
                            data: {
                                action: 'ww_crm_save_lead',
                                nonce: wwcrm.nonce,
                                name: formData.name,
                                phone: formData.phone,
                                email: formData.email,
                                message: formData.message,
                                source: formData.source,
                                source_url: formData.source_url
                            }
                        });
                    }
                });
            }
        });

        // Track page views for lead source
        if (wwcrm.settings.auto_capture) {
            // Store current page URL for potential lead capture
            sessionStorage.setItem('ww_crm_current_page', window.location.href);
        }
    });

    // Expose globally for external access
    window.WWCRM = {
        ChatWidget: WhatsAppChatWidget,
        initChatWidget: initChatWidget
    };

});