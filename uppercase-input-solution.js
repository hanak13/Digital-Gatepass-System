/**
 * ========================================
 * AUTO UPPERCASE INPUT SCRIPT
 * ========================================
 * Converts all text inputs to UPPERCASE automatically
 * EXCEPT: userid, username, password fields
 * 
 * Usage: Include this file in your pages
 * <script src="uppercase-input-solution.js"></script>
 */

(function() {
    'use strict';
    
    // ✅ Fields to EXCLUDE from uppercase conversion
    const EXCLUDED_FIELDS = [
        'userid',
        'user_id', 
        'username',
        'user_name',
        'password',
        'pass',
        'old_password',
        'new_password',
        'confirm_password',
        'email',  // Usually emails are case-sensitive
        'search'  // Search fields better kept as-is
    ];
    
    /**
     * Check if field should be excluded from uppercase
     */
    function shouldExclude(element) {
        // Check by name attribute
        const name = (element.name || '').toLowerCase();
        if (EXCLUDED_FIELDS.some(field => name.includes(field))) {
            return true;
        }
        
        // Check by id attribute
        const id = (element.id || '').toLowerCase();
        if (EXCLUDED_FIELDS.some(field => id.includes(field))) {
            return true;
        }
        
        // Check by type attribute (password fields)
        const type = (element.type || '').toLowerCase();
        if (type === 'password' || type === 'email') {
            return true;
        }
        
        // Check for data-no-uppercase attribute
        if (element.hasAttribute('data-no-uppercase')) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Convert input value to uppercase
     */
    function convertToUppercase(element) {
        const cursorPos = element.selectionStart;
        const cursorEnd = element.selectionEnd;
        
        element.value = element.value.toUpperCase();
        
        // Restore cursor position
        element.setSelectionRange(cursorPos, cursorEnd);
    }
    
    /**
     * Attach uppercase handler to an input element
     */
    function attachUppercaseHandler(element) {
        // Skip if already attached
        if (element.hasAttribute('data-uppercase-attached')) {
            return;
        }
        
        // Skip if should be excluded
        if (shouldExclude(element)) {
            return;
        }
        
        // Add event listener for input event
        element.addEventListener('input', function(e) {
            convertToUppercase(this);
        });
        
        // Mark as attached
        element.setAttribute('data-uppercase-attached', 'true');
        
        console.log('✅ Uppercase handler attached:', element.name || element.id || 'unnamed');
    }
    
    /**
     * Initialize uppercase conversion for all text inputs
     */
    function initializeUppercase() {
        // Find all text input fields
        const textInputs = document.querySelectorAll(
            'input[type="text"], input:not([type]), textarea'
        );
        
        textInputs.forEach(input => {
            attachUppercaseHandler(input);
        });
        
        console.log(`🔄 Auto-uppercase initialized for ${textInputs.length} fields`);
    }
    
    /**
     * Observer for dynamically added inputs
     */
    function observeDynamicInputs() {
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                mutation.addedNodes.forEach(function(node) {
                    if (node.nodeType === 1) { // Element node
                        // Check if the node itself is an input
                        if (node.matches && node.matches('input[type="text"], input:not([type]), textarea')) {
                            attachUppercaseHandler(node);
                        }
                        
                        // Check for inputs inside the node
                        const inputs = node.querySelectorAll && node.querySelectorAll('input[type="text"], input:not([type]), textarea');
                        if (inputs) {
                            inputs.forEach(input => attachUppercaseHandler(input));
                        }
                    }
                });
            });
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    // ✅ Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            initializeUppercase();
            observeDynamicInputs();
        });
    } else {
        initializeUppercase();
        observeDynamicInputs();
    }
    
})();
