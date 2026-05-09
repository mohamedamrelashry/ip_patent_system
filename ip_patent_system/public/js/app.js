/**
 * IP & Patent Tracking System
 * Main JavaScript File
 * Version: 1.0
 */

// =====================================
// API Helper Module
// =====================================
const API = {
    baseUrl: '/ip_patent_system/public',
    
    async get(endpoint) {
        try {
            const response = await fetch(this.baseUrl + endpoint, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API GET Error:', error);
            throw error;
        }
    },
    
    async post(endpoint, data) {
        try {
            const response = await fetch(this.baseUrl + endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API POST Error:', error);
            throw error;
        }
    },
    
    async postForm(endpoint, formData) {
        try {
            const response = await fetch(this.baseUrl + endpoint, {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API Form POST Error:', error);
            throw error;
        }
    },
    
    async put(endpoint, data) {
        try {
            const response = await fetch(this.baseUrl + endpoint, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API PUT Error:', error);
            throw error;
        }
    },
    
    async delete(endpoint) {
        try {
            const response = await fetch(this.baseUrl + endpoint, {
                method: 'DELETE',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API DELETE Error:', error);
            throw error;
        }
    }
};

// =====================================
// Date Helper Functions
// =====================================
const DateHelper = {
    formatDate(dateString, format = 'YYYY-MM-DD') {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return 'Invalid Date';
        
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        
        if (format === 'YYYY-MM-DD') {
            return `${year}-${month}-${day}`;
        } else if (format === 'MM/DD/YYYY') {
            return `${month}/${day}/${year}`;
        } else if (format === 'DD/MM/YYYY') {
            return `${day}/${month}/${year}`;
        }
        
        return date.toLocaleDateString();
    },
    
    getDaysDifference(date1, date2) {
        const d1 = new Date(date1);
        const d2 = new Date(date2);
        const diffTime = Math.abs(d2 - d1);
        return Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    },
    
    getDeadlineClass(dueDate) {
        const today = new Date();
        const due = new Date(dueDate);
        const daysDiff = Math.ceil((due - today) / (1000 * 60 * 60 * 24));
        
        if (daysDiff < 0) return 'deadline-urgent';
        if (daysDiff < 30) return 'deadline-warning';
        return 'deadline-ok';
    },
    
    isDateExpired(date) {
        return new Date(date) < new Date();
    },
    
    addDays(date, days) {
        const result = new Date(date);
        result.setDate(result.getDate() + days);
        return result;
    }
};

// =====================================
// UI Helper Functions
// =====================================
const UI = {
    showAlert(message, type = 'success') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.innerHTML = `
            <span>${message}</span>
            <button class="close-alert" style="margin-left: auto; background: none; border: none; cursor: pointer;">&times;</button>
        `;
        
        const container = document.querySelector('.container');
        if (container) {
            container.insertBefore(alertDiv, container.firstChild);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
            
            // Close button functionality
            const closeBtn = alertDiv.querySelector('.close-alert');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => alertDiv.remove());
            }
        }
    },
    
    showLoading(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = '<div class="spinner"></div>';
        }
    },
    
    hideLoading(elementId, content) {
        const element = document.getElementById(elementId);
        if (element) {
            element.innerHTML = content;
        }
    },
    
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            modal.style.display = 'flex';
            
            // Close when clicking outside
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeModal(modalId);
                }
            });
        }
    },
    
    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }
    },
    
    populateSelect(selectId, options, valueKey, textKey) {
        const select = document.getElementById(selectId);
        if (!select) return;
        
        select.innerHTML = '<option value="">Select an option</option>';
        options.forEach(option => {
            const value = option[valueKey];
            const text = option[textKey];
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = text;
            select.appendChild(opt);
        });
    },
    
    validateForm(formId) {
        const form = document.getElementById(formId);
        if (!form) return true;
        
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('error');
                
                // Add error message if not exists
                let errorMsg = field.parentElement.querySelector('.error-message');
                if (!errorMsg) {
                    errorMsg = document.createElement('small');
                    errorMsg.className = 'error-message';
                    errorMsg.style.color = '#ef4444';
                    errorMsg.style.fontSize = '0.75rem';
                    errorMsg.style.marginTop = '0.25rem';
                    errorMsg.style.display = 'block';
                    errorMsg.textContent = 'This field is required';
                    field.parentElement.appendChild(errorMsg);
                }
            } else {
                field.classList.remove('error');
                const errorMsg = field.parentElement.querySelector('.error-message');
                if (errorMsg) errorMsg.remove();
            }
        });
        
        return isValid;
    },
    
    copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(() => {
            this.showAlert('Copied to clipboard!', 'success');
        }).catch(() => {
            this.showAlert('Failed to copy', 'danger');
        });
    }
};

// =====================================
// Patent Specific Functions
// =====================================

// FR-B03: Claim Tree Visualization
function renderClaimTree(containerId, claimTree) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    let html = '<div class="claim-tree">';
    
    for (const [claimId, claimData] of Object.entries(claimTree)) {
        html += `
            <div class="independent-claim">
                <strong>Claim ${claimData.claim.claimNumber}</strong>
                <p class="mt-1">${claimData.claim.claimText.substring(0, 150)}${claimData.claim.claimText.length > 150 ? '...' : ''}</p>
            </div>
        `;
        
        if (claimData.dependents && claimData.dependents.length > 0) {
            html += '<div style="margin-left: 1.5rem;">';
            claimData.dependents.forEach(dependent => {
                html += `
                    <div class="dependent-claim">
                        <strong>Dependent Claim ${dependent.claimNumber}</strong> 
                        (depends on claim ${dependent.parentNumber})
                        <p class="mt-1">${dependent.claimText.substring(0, 100)}${dependent.claimText.length > 100 ? '...' : ''}</p>
                    </div>
                `;
            });
            html += '</div>';
        }
    }
    
    html += '</div>';
    container.innerHTML = html;
}

// FR-B04: Generate Patent Family Tree
async function generatePatentFamilyTree(patentId, containerId) {
    try {
        const family = await API.get(`/patent/family/${patentId}`);
        const container = document.getElementById(containerId);
        
        if (!container) return;
        
        function renderFamilyTree(nodes, level = 0) {
            let html = '';
            nodes.forEach(node => {
                html += `
                    <div style="margin-left: ${level * 20}px; margin-bottom: 10px;">
                        <div class="card" style="padding: 10px; background: ${level === 0 ? '#eff6ff' : '#f9fafb'}">
                            <strong>${node.applicationNumber || node.number}</strong><br>
                            <small>${node.title ? node.title.substring(0, 50) : 'No title'}</small><br>
                            <small>Status: ${node.status || 'Unknown'} | Filing: ${node.filingDate || 'N/A'}</small>
                        </div>
                    </div>
                `;
                if (node.children && node.children.length > 0) {
                    html += renderFamilyTree(node.children, level + 1);
                }
            });
            return html;
        }
        
        container.innerHTML = renderFamilyTree(Array.isArray(family) ? family : [family]);
    } catch (error) {
        console.error('Error generating family tree:', error);
        UI.showAlert('Failed to generate patent family tree', 'danger');
    }
}

// FR-E01: Calculate and Display IP Strength Score
async function calculateIPStrength(patentId, containerId) {
    try {
        UI.showLoading(containerId);
        const score = await API.get(`/analytics/strength/${patentId}`);
        
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `
                <div class="text-center">
                    <div class="stat-value">${score.total_score}</div>
                    <div class="stat-label">Overall IP Strength Score (out of 100)</div>
                </div>
                <div class="progress-bar mt-4">
                    <div class="progress-fill" style="width: ${score.total_score}%"></div>
                </div>
                <div class="mt-4">
                    <h4>Score Breakdown</h4>
                    <table class="data-table">
                        <tr><td>Claims</td><td>${score.breakdown.claims}/20</td></tr>
                        <tr><td>Protection Remaining</td><td>${score.breakdown.protection_remaining}/20</td></tr>
                        <tr><td>Jurisdictions</td><td>${score.breakdown.jurisdictions}/20</td></tr>
                        <tr><td>Licenses</td><td>${score.breakdown.licenses}/20</td></tr>
                        <tr><td>Family Size</td><td>${score.breakdown.family_size}/20</td></tr>
                    </table>
                </div>
            `;
        }
        
        UI.hideLoading(containerId, '');
        return score;
    } catch (error) {
        console.error('Error calculating IP strength:', error);
        UI.showAlert('Failed to calculate IP strength score', 'danger');
        UI.hideLoading(containerId, '<p class="text-center text-danger">Failed to load score</p>');
        return null;
    }
}

// FR-D01: Calculate Royalty
async function calculateRoyalty(agreementId, salesData) {
    try {
        const result = await API.post(`/license/royalty/${agreementId}`, {
            sales_data: JSON.stringify(salesData)
        });
        return result.royalties;
    } catch (error) {
        console.error('Error calculating royalty:', error);
        UI.showAlert('Failed to calculate royalty', 'danger');
        return null;
    }
}

// FR-C02: Convert Currency
async function convertCurrency(amount, fromCurrency, toCurrency) {
    try {
        const result = await API.post('/annuity/convert-fee', {
            amount: amount,
            from_currency: fromCurrency,
            to_currency: toCurrency
        });
        return result.converted;
    } catch (error) {
        console.error('Error converting currency:', error);
        return amount;
    }
}

// FR-C04: Calculate Late Fee
function calculateLateFee(amount, daysLate) {
    if (daysLate <= 0) return 0;
    
    if (daysLate <= 30) {
        return amount * 0.10;
    } else if (daysLate <= 60) {
        return amount * 0.25;
    } else if (daysLate <= 90) {
        return amount * 0.50;
    } else {
        return amount;
    }
}

// FR-A06: Check Conflicts
async function checkConflicts(disclosureId) {
    try {
        const result = await API.get(`/disclosure/conflicts/${disclosureId}`);
        
        if (result.has_conflicts) {
            let conflictHtml = `
                <div class="alert alert-warning">
                    <strong>⚠️ Potential Conflicts Detected</strong>
                    <p>The following inventors may have conflicts of interest:</p>
                </div>
                <ul>
            `;
            
            result.conflicts.forEach(conflict => {
                conflictHtml += `
                    <li>
                        <strong>${conflict.name}</strong><br>
                        Department: ${conflict.department || 'N/A'}<br>
                        Organization: ${conflict.organization || 'No affiliation on record'}
                    </li>
                `;
            });
            
            conflictHtml += '</ul>';
            
            // Show in modal
            const modalContent = document.getElementById('conflictModalContent');
            if (modalContent) {
                modalContent.innerHTML = conflictHtml;
                UI.openModal('conflictModal');
            } else {
                UI.showAlert('Conflicts detected. Please review inventor affiliations.', 'warning');
            }
        } else {
            UI.showAlert('No conflicts detected', 'success');
        }
        
        return result;
    } catch (error) {
        console.error('Error checking conflicts:', error);
        UI.showAlert('Failed to check conflicts', 'danger');
        return null;
    }
}

// FR-B07: Validate Document
async function validateDocument(file, jurisdiction) {
    const formData = new FormData();
    formData.append('document', file);
    formData.append('jurisdiction', jurisdiction);
    
    try {
        const result = await API.postForm('/patent/validate-document', formData);
        
        if (!result.valid) {
            UI.showAlert(`Document validation failed:\n${result.errors.join('\n')}`, 'danger');
            return false;
        }
        
        UI.showAlert('Document validation passed!', 'success');
        return true;
    } catch (error) {
        console.error('Error validating document:', error);
        UI.showAlert('Failed to validate document', 'danger');
        return false;
    }
}

// FR-E05: Bulk Update Patents
async function bulkUpdatePatents(patentIds, updates) {
    try {
        const result = await API.post('/analytics/bulk-action', {
            patent_ids: patentIds,
            updates: JSON.stringify(updates)
        });
        
        UI.showAlert(`Updated ${result.success.length} patents. Failed: ${result.failed.length}`, 
                     result.failed.length === 0 ? 'success' : 'warning');
        
        return result;
    } catch (error) {
        console.error('Error in bulk update:', error);
        UI.showAlert('Bulk update failed', 'danger');
        return null;
    }
}

// FR-E04: Calculate Portfolio Value
async function calculatePortfolioValue(patentIds, model = 'default') {
    try {
        UI.showLoading('valuationContainer');
        const result = await API.post('/analytics/valuation', {
            patent_ids: patentIds,
            valuation_model: model
        });
        
        UI.hideLoading('valuationContainer', '');
        return result;
    } catch (error) {
        console.error('Error calculating portfolio value:', error);
        UI.showAlert('Failed to calculate portfolio value', 'danger');
        UI.hideLoading('valuationContainer', '');
        return null;
    }
}

// =====================================
// Event Handlers and Initialization
// =====================================

// Handle form submissions with validation
function initializeFormHandlers() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', (e) => {
            if (!UI.validateForm(form.id)) {
                e.preventDefault();
                UI.showAlert('Please fill in all required fields', 'warning');
            }
        });
    });
}

// Handle AJAX form submissions
function initializeAjaxForms() {
    const forms = document.querySelectorAll('form[data-ajax]');
    forms.forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const url = form.getAttribute('action');
            const method = form.getAttribute('method') || 'POST';
            const formData = new FormData(form);
            
            try {
                const response = await fetch(url, {
                    method: method,
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    UI.showAlert(result.message || 'Operation successful', 'success');
                    if (form.getAttribute('data-reload')) {
                        setTimeout(() => location.reload(), 1500);
                    }
                } else {
                    UI.showAlert(result.message || 'Operation failed', 'danger');
                }
            } catch (error) {
                console.error('Form submission error:', error);
                UI.showAlert('An error occurred', 'danger');
            }
        });
    });
}

// Initialize deadline auto-refresh
function initializeDeadlineRefresh() {
    const deadlinesContainer = document.getElementById('deadlinesList');
    if (deadlinesContainer) {
        setInterval(async () => {
            try {
                const response = await fetch('/ip_patent_system/public/annuity/deadlines?ajax=1');
                const deadlines = await response.json();
                
                if (deadlines && deadlines.length > 0) {
                    deadlinesContainer.innerHTML = deadlines.map(d => `
                        <div class="alert alert-warning ${DateHelper.getDeadlineClass(d.dueDate)}">
                            <strong>⏰ ${d.deadlineType.toUpperCase()}</strong><br>
                            ${d.description}<br>
                            <small>Due: ${DateHelper.formatDate(d.dueDate)}</small>
                        </div>
                    `).join('');
                }
            } catch (error) {
                console.error('Error refreshing deadlines:', error);
            }
        }, 30000);
    }
}

// Initialize claim tree viewer
function initializeClaimTreeViewer() {
    const claimTreeButtons = document.querySelectorAll('[data-show-claim-tree]');
    claimTreeButtons.forEach(button => {
        button.addEventListener('click', async () => {
            const patentId = button.getAttribute('data-patent-id');
            if (patentId) {
                try {
                    const claimTree = await API.get(`/patent/claim-tree/${patentId}`);
                    renderClaimTree('claimTreeContainer', claimTree);
                    UI.openModal('claimTreeModal');
                } catch (error) {
                    console.error('Error loading claim tree:', error);
                    UI.showAlert('Failed to load claim tree', 'danger');
                }
            }
        });
    });
}

// Initialize document upload validation
function initializeDocumentUpload() {
    const fileInputs = document.querySelectorAll('input[type="file"][data-validate-document]');
    fileInputs.forEach(input => {
        input.addEventListener('change', async (e) => {
            const file = e.target.files[0];
            const jurisdiction = input.getAttribute('data-jurisdiction');
            
            if (file && jurisdiction) {
                await validateDocument(file, jurisdiction);
            }
        });
    });
}

// Search functionality
function initializeSearch() {
    const searchInput = document.getElementById('globalSearch');
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                const searchTerm = e.target.value;
                if (searchTerm.length >= 2) {
                    // Implement search logic here
                    console.log('Searching for:', searchTerm);
                }
            }, 300);
        });
    }
}

// Dashboard charts initialization (using Chart.js if available)
function initializeDashboardCharts() {
    if (typeof Chart !== 'undefined') {
        // Patent status chart
        const statusCtx = document.getElementById('patentStatusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Granted', 'Pending', 'Examination', 'Rejected'],
                    datasets: [{
                        data: [30, 25, 15, 10],
                        backgroundColor: ['#10b981', '#f59e0b', '#3b82f6', '#ef4444']
                    }]
                }
            });
        }
        
        // Deadline chart
        const deadlineCtx = document.getElementById('deadlineChart');
        if (deadlineCtx) {
            new Chart(deadlineCtx, {
                type: 'bar',
                data: {
                    labels: ['This Week', 'Next Week', 'This Month', 'Next Month'],
                    datasets: [{
                        label: 'Upcoming Deadlines',
                        data: [5, 12, 8, 15],
                        backgroundColor: '#3b82f6'
                    }]
                }
            });
        }
    }
}

// =====================================
// Document Ready Initialization
// =====================================
document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initializeFormHandlers();
    initializeAjaxForms();
    initializeDeadlineRefresh();
    initializeClaimTreeViewer();
    initializeDocumentUpload();
    initializeSearch();
    initializeDashboardCharts();
    
    // Add deadline classes to due date elements
    document.querySelectorAll('[data-due-date]').forEach(el => {
        const dueDate = el.getAttribute('data-due-date');
        if (dueDate) {
            el.classList.add(DateHelper.getDeadlineClass(dueDate));
        }
    });
    
    // Initialize tooltips
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(el => {
        const title = el.getAttribute('data-tooltip');
        if (title) {
            el.setAttribute('title', title);
        }
    });
    
    console.log('IP Patent Tracking System initialized');
});

// Export for use in other modules (if using modules)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = { API, DateHelper, UI, calculateIPStrength, renderClaimTree };
}