// Vehicle Inspection System - Main JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Alert auto-hide functionality
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 300);
        }, 5000);
    });

    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('[data-confirm]');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Form validation helpers
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });

    function validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');

        requiredFields.forEach(function(field) {
            if (!field.value.trim()) {
                field.classList.add('error');
                isValid = false;
            } else {
                field.classList.remove('error');
            }
        });

        return isValid;
    }

    // Dynamic form field updates
    const conditionalFields = document.querySelectorAll('[data-show-when]');
    conditionalFields.forEach(function(field) {
        const trigger = document.querySelector(field.getAttribute('data-show-when'));
        if (trigger) {
            trigger.addEventListener('change', function() {
                toggleFieldVisibility(field, this);
            });
            toggleFieldVisibility(field, trigger);
        }
    });

    function toggleFieldVisibility(field, trigger) {
        const value = trigger.value;
        const expectedValue = field.getAttribute('data-show-value');

        if (expectedValue) {
            field.style.display = (value === expectedValue) ? 'block' : 'none';
        }
    }

    // Table sorting
    const sortableTables = document.querySelectorAll('table[data-sortable]');
    sortableTables.forEach(function(table) {
        const headers = table.querySelectorAll('th[data-sort]');
        headers.forEach(function(header) {
            header.style.cursor = 'pointer';
            header.addEventListener('click', function() {
                sortTable(table, this);
            });
        });
    });

    function sortTable(table, header) {
        const column = header.getAttribute('data-sort');
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));

        rows.sort(function(a, b) {
            const aVal = a.querySelector(`td:nth-child(${column})`).textContent.trim();
            const bVal = b.querySelector(`td:nth-child(${column})`).textContent.trim();

            return aVal.localeCompare(bVal);
        });

        rows.forEach(function(row) {
            tbody.appendChild(row);
        });
    }

    // Print functionality
    const printButtons = document.querySelectorAll('[data-print]');
    printButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            window.print();
        });
    });

    console.log('Vehicle Inspection System loaded successfully');
});

// Mobile sidebar toggle function
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('show');
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.querySelector('.sidebar');
    const toggleBtn = document.querySelector('.mobile-menu-toggle');

    if (window.innerWidth <= 768) {
        if (!sidebar.contains(event.target) && event.target !== toggleBtn) {
            sidebar.classList.remove('show');
        }
    }
});

// PDF Generation Function
async function generatePDF(inspectionId) {
    try {
        // Show loading state
        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating PDF...';
        btn.disabled = true;

        // Fetch inspection data
        const response = await fetch(`download_pdf.php?id=${inspectionId}&format=json`);
        if (!response.ok) {
            throw new Error('Failed to fetch inspection data');
        }

        const data = await response.json();
        if (data.error) {
            throw new Error(data.error);
        }

        // Create PDF
        const { jsPDF } = window.jspdf;
        const pdf = new jsPDF('p', 'mm', 'a4');

        // Set up PDF properties
        pdf.setProperties({
            title: `Inspection Report - ${data.inspection.vehicle_reg}`,
            subject: 'Vehicle Inspection Report',
            author: 'Vehicle Inspection System'
        });

        let yPosition = 20;
        const pageWidth = pdf.internal.pageSize.getWidth();
        const pageHeight = pdf.internal.pageSize.getHeight();
        const margin = 20;
        const maxWidth = pageWidth - 2 * margin;

        // Helper function to add text with word wrap
        function addWrappedText(text, x, y, maxWidth, lineHeight = 5) {
            const lines = pdf.splitTextToSize(text, maxWidth);
            for (let i = 0; i < lines.length; i++) {
                if (y > pageHeight - 30) {
                    pdf.addPage();
                    y = 20;
                }
                pdf.text(lines[i], x, y);
                y += lineHeight;
            }
            return y;
        }

        // Company Branding Header - More compact
        pdf.setFillColor(240, 240, 240);
        pdf.rect(margin - 5, 10, maxWidth + 10, 25, 'F');

        // Company Logo and Name - Left side (logo above name)
        try {
            // Center logo and name in left area
            const leftAreaWidth = 80; // Approximate width for left side branding
            const logoWidth = 14;
            const logoHeight = 14;
            const logoX = margin + (leftAreaWidth - logoWidth) / 2;

            // Logo centered (raised higher)
            pdf.addImage('../images/logo.png', 'PNG', logoX, yPosition - 3, logoWidth, logoHeight);

            // Company name below logo, centered (raised higher)
            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            const nameWidth = pdf.getTextWidth('WoodnorkGreen');
            const nameX = margin + (leftAreaWidth - nameWidth) / 2;
            pdf.text('WoodnorkGreen', nameX, yPosition + logoHeight - 1);
        } catch (error) {
            // Fallback if logo not found - just company name, centered
            const leftAreaWidth = 80;
            pdf.setFontSize(12);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            const nameWidth = pdf.getTextWidth('WoodnorkGreen');
            const nameX = margin + (leftAreaWidth - nameWidth) / 2;
            pdf.text('WoodnorkGreen', nameX, yPosition + 4);
        }

        // Report Info - Right side (compact)
        const rightX = pageWidth - margin - 50;
        pdf.setFontSize(9);
        pdf.setFont('helvetica', 'bold');
        pdf.text('INSPECTION REPORT', rightX, yPosition);
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(7);
        pdf.text(`ID: ${inspectionId}`, rightX, yPosition + 4);
        pdf.text(`Date: ${new Date().toLocaleDateString()}`, rightX, yPosition + 8);
        pdf.text(`Inspector: ${data.inspection.inspector_name}`, rightX, yPosition + 12);

        yPosition += 25;

        // Simple header with grey background for main title
        pdf.setFillColor(245, 245, 245);
        pdf.rect(margin - 5, yPosition - 7, maxWidth + 10, 10, 'F');

        // Title - smaller font
        pdf.setFontSize(14);
        pdf.setFont('helvetica', 'bold');
        pdf.setTextColor(33, 33, 33);
        yPosition = addWrappedText('VEHICLE INSPECTION REPORT', margin, yPosition, maxWidth, 6);

        yPosition += 5;

        // Basic Information - Simple grey header
        pdf.setFillColor(220, 220, 220);
        pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

        pdf.setFontSize(11);
        pdf.setFont('helvetica', 'bold');
        pdf.setTextColor(33, 33, 33);
        yPosition = addWrappedText('Basic Information', margin, yPosition, maxWidth, 4);

        yPosition += 3;
        pdf.setFontSize(8);
        pdf.setFont('helvetica', 'normal');

        // Create three columns with vertical label-value layout
        const colWidth = (maxWidth - 10) / 3; // 10 for spacing between columns
        const col1X = margin;
        const col2X = margin + colWidth + 5;
        const col3X = margin + 2 * (colWidth + 5);

        const basicInfo = [
            // Column 1
            [
                ['Vehicle Registration:', data.inspection.vehicle_reg],
                ['Inspector:', data.inspection.inspector_name]
            ],
            // Column 2
            [
                ['Inspection Date:', new Date(data.inspection.inspection_date).toLocaleDateString()],
                ['Inspection Time:', data.inspection.inspection_time ? new Date(`1970-01-01T${data.inspection.inspection_time}`).toLocaleTimeString() : 'Not specified']
            ],
            // Column 3
            [
                ['Odometer Reading:', data.inspection.odometer || 'Not specified'],
                ['Fuel Amount:', data.inspection.fuel_amount ? `${data.inspection.fuel_amount} Litres` : 'Not specified']
            ]
        ];

        // Add additional info below in a separate row
        const additionalInfo = [
            ['Vehicle Condition:', data.inspection.acceptable.toUpperCase()],
            ['Status:', data.inspection.status.charAt(0).toUpperCase() + data.inspection.status.slice(1)],
            ['Report Generated:', new Date().toLocaleDateString()]
        ];

        // Track the tallest column to position next section
        let maxColumnHeight = yPosition;

        // First row - three columns
        basicInfo.forEach((column, colIndex) => {
            let colY = yPosition;
            const colX = colIndex === 0 ? col1X : colIndex === 1 ? col2X : col3X;

            column.forEach(([label, value]) => {
                // Label
                pdf.setFont('helvetica', 'bold');
                pdf.text(label, colX, colY);
                colY += 4;

                // Value
                pdf.setFont('helvetica', 'normal');
                const valueLines = pdf.splitTextToSize(value, colWidth - 10);
                valueLines.forEach((line, lineIndex) => {
                    pdf.text(line, colX, colY + (lineIndex * 3));
                });

                colY += Math.max(6, valueLines.length * 3 + 2);
            });

            maxColumnHeight = Math.max(maxColumnHeight, colY);
        });

        yPosition = maxColumnHeight + 5;

        // Second row - additional info in three columns
        const addColWidth = (maxWidth - 10) / 3;
        const addCol1X = margin;
        const addCol2X = margin + addColWidth + 5;
        const addCol3X = margin + 2 * (addColWidth + 5);

        additionalInfo.forEach((item, index) => {
            const colX = index === 0 ? addCol1X : index === 1 ? addCol2X : addCol3X;
            let colY = yPosition;

            // Label
            pdf.setFont('helvetica', 'bold');
            pdf.text(item[0], colX, colY);
            colY += 4;

            // Value
            pdf.setFont('helvetica', 'normal');
            const valueLines = pdf.splitTextToSize(item[1], addColWidth - 10);
            valueLines.forEach((line, lineIndex) => {
                pdf.text(line, colX, colY + (lineIndex * 3));
            });

            colY += Math.max(6, valueLines.length * 3 + 2);
            maxColumnHeight = Math.max(maxColumnHeight, colY);
        });

        yPosition = maxColumnHeight + 5;

        // Inspection Checklist
        if (data.inspection_items && data.inspection_items.length > 0) {
            if (yPosition > pageHeight - 60) {
                pdf.addPage();
                yPosition = 20;
            }

            pdf.setFillColor(200, 200, 200);
            pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            yPosition = addWrappedText('Inspection Checklist', margin, yPosition, maxWidth, 4);

            yPosition += 2;
            pdf.setFontSize(8);
            pdf.setFont('helvetica', 'normal');

            // Create two-column layout for checklist
            const checklistLeftWidth = maxWidth - 25; // Leave space for status column
            const statusColumnX = margin + checklistLeftWidth + 5;

            data.inspection_items.forEach(item => {
                if (yPosition > pageHeight - 25) {
                    pdf.addPage();
                    yPosition = 20;
                }

                // Item description (left column)
                const descLines = pdf.splitTextToSize(item.item_name, checklistLeftWidth);
                descLines.forEach((line, lineIndex) => {
                    pdf.text(line, margin, yPosition + (lineIndex * 4));
                });

                // Status (right column)
                const status = item.item_value ? item.item_value.toUpperCase() : 'Not Checked';
                pdf.setFont('helvetica', 'bold');
                pdf.text(status, statusColumnX, yPosition);
                pdf.setFont('helvetica', 'normal');

                yPosition += Math.max(5, descLines.length * 4 + 1);

                // Remarks (if any) - spans full width
                if (item.remarks) {
                    pdf.setFont('helvetica', 'italic');
                    const remarkLines = pdf.splitTextToSize(`Remarks: ${item.remarks}`, maxWidth);
                    remarkLines.forEach((line, lineIndex) => {
                        if (yPosition > pageHeight - 15) {
                            pdf.addPage();
                            yPosition = 20;
                        }
                        pdf.text(line, margin, yPosition + (lineIndex * 3));
                    });
                    pdf.setFont('helvetica', 'normal');
                    yPosition += remarkLines.length * 3 + 2;
                }
            });

            yPosition += 3;
        }

        // Comments
        if (data.inspection.comments) {
            if (yPosition > pageHeight - 40) {
                pdf.addPage();
                yPosition = 20;
            }

            pdf.setFillColor(200, 200, 200);
            pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            yPosition = addWrappedText('Inspector Comments', margin, yPosition, maxWidth, 4);

            yPosition += 2;
            pdf.setFontSize(8);
            pdf.setFont('helvetica', 'normal');
            yPosition = addWrappedText(data.inspection.comments, margin, yPosition, maxWidth, 4);
            yPosition += 3;
        }

        // Defects - Two Column Layout
        if (data.inspection.defects_immediate || data.inspection.defects_days) {
            if (yPosition > pageHeight - 60) {
                pdf.addPage();
                yPosition = 20;
            }

            pdf.setFillColor(200, 200, 200);
            pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            yPosition = addWrappedText('Defects Report', margin, yPosition, maxWidth, 4);

            yPosition += 2;
            pdf.setFontSize(8);
            pdf.setFont('helvetica', 'normal');

            // Create two columns for defects
            const defectColWidth = (maxWidth - 10) / 2; // 10 for spacing
            const defectCol1X = margin;
            const defectCol2X = margin + defectColWidth + 10;

            let defectY1 = yPosition;
            let defectY2 = yPosition;

            // Left column - Immediate repairs
            if (data.inspection.defects_immediate) {
                pdf.setFont('helvetica', 'bold');
                pdf.text('Immediate Repairs Required:', defectCol1X, defectY1);
                defectY1 += 6;

                pdf.setFont('helvetica', 'normal');
                const immediateLines = pdf.splitTextToSize(data.inspection.defects_immediate, defectColWidth - 5);
                immediateLines.forEach(line => {
                    pdf.text(line, defectCol1X + 5, defectY1);
                    defectY1 += 4;
                });
            }

            // Right column - Non-urgent repairs
            if (data.inspection.defects_days) {
                pdf.setFont('helvetica', 'bold');
                pdf.text('Repairs within few days:', defectCol2X, defectY2);
                defectY2 += 6;

                pdf.setFont('helvetica', 'normal');
                const daysLines = pdf.splitTextToSize(data.inspection.defects_days, defectColWidth - 5);
                daysLines.forEach(line => {
                    pdf.text(line, defectCol2X + 5, defectY2);
                    defectY2 += 4;
                });
            }

            // Move to next section after the taller column
            yPosition = Math.max(defectY1, defectY2) + 8;
        }

        // Review Information - Two Column Layout
        if (data.inspection.review_status) {
            if (yPosition > pageHeight - 50) {
                pdf.addPage();
                yPosition = 20;
            }

            pdf.setFillColor(200, 200, 200);
            pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            yPosition = addWrappedText('Review Information', margin, yPosition, maxWidth, 4);

            yPosition += 2;
            pdf.setFontSize(8);

            // Create two columns for review info
            const reviewColWidth = (maxWidth - 10) / 2;
            const reviewCol1X = margin;
            const reviewCol2X = margin + reviewColWidth + 10;

            // Left column
            pdf.setFont('helvetica', 'bold');
            pdf.text('Review Status:', reviewCol1X, yPosition);
            pdf.setFont('helvetica', 'normal');
            pdf.text(data.inspection.review_status.charAt(0).toUpperCase() + data.inspection.review_status.slice(1), reviewCol1X + 35, yPosition);

            if (data.inspection.reviewer_name) {
                pdf.setFont('helvetica', 'bold');
                pdf.text('Reviewed by:', reviewCol1X, yPosition + 6);
                pdf.setFont('helvetica', 'normal');
                pdf.text(data.inspection.reviewer_name, reviewCol1X + 35, yPosition + 6);
            }

            // Right column
            if (data.inspection.reviewed_at) {
                pdf.setFont('helvetica', 'bold');
                pdf.text('Review Date:', reviewCol2X, yPosition);
                pdf.setFont('helvetica', 'normal');
                pdf.text(new Date(data.inspection.reviewed_at).toLocaleDateString(), reviewCol2X + 30, yPosition);
            }

            yPosition += 18;

            // Review comments (full width if present)
            if (data.inspection.review_comments) {
                pdf.setFont('helvetica', 'bold');
                yPosition = addWrappedText('Review Comments:', margin, yPosition, maxWidth, 5);
                yPosition += 2;

                pdf.setFont('helvetica', 'normal');
                yPosition = addWrappedText(data.inspection.review_comments, margin + 5, yPosition, maxWidth - 10, 4);
                yPosition += 5;
            } else {
                yPosition += 5;
            }
        }

        // Photos
        if (data.photos && data.photos.length > 0) {
            if (yPosition > pageHeight - 40) {
                pdf.addPage();
                yPosition = 20;
            }

            pdf.setFillColor(200, 200, 200);
            pdf.rect(margin - 5, yPosition - 6, maxWidth + 10, 8, 'F');

            pdf.setFontSize(11);
            pdf.setFont('helvetica', 'bold');
            pdf.setTextColor(33, 33, 33);
            yPosition = addWrappedText('Vehicle Photos', margin, yPosition, maxWidth, 4);

            yPosition += 2;
            pdf.setFontSize(8);
            pdf.setFont('helvetica', 'normal');

            data.photos.forEach((photo, index) => {
                if (yPosition > pageHeight - 15) {
                    pdf.addPage();
                    yPosition = 20;
                }
                pdf.text(`${index + 1}. ${photo.original_name} (${(photo.file_size / 1024).toFixed(1)} KB)`, margin, yPosition);
                yPosition += 4;
            });

            yPosition += 3;
            pdf.setFont('helvetica', 'italic');
            pdf.text('Note: Actual photos are not embedded in PDF for file size optimization.', margin, yPosition);
            pdf.text('Photos are available in the web interface.', margin, yPosition + 5);
        }

        // Footer
        const totalPages = pdf.internal.getNumberOfPages();
        for (let i = 1; i <= totalPages; i++) {
            pdf.setPage(i);
            pdf.setFontSize(8);
            pdf.setFont('helvetica', 'italic');
            pdf.text(`Generated by Vehicle Inspection System on ${new Date().toLocaleString()}`, margin, pageHeight - 10);
            pdf.text(`Report ID: ${inspectionId} | Inspector: ${data.inspection.inspector_name}`, margin, pageHeight - 5);
            pdf.text(`Page ${i} of ${totalPages}`, pageWidth - 30, pageHeight - 5);
        }

        // Save PDF
        const filename = `inspection_${data.inspection.vehicle_reg}_${new Date(data.inspection.inspection_date).toISOString().split('T')[0]}.pdf`;
        pdf.save(filename);

        // Reset button
        btn.innerHTML = originalText;
        btn.disabled = false;

    } catch (error) {
        console.error('PDF generation error:', error);
        alert('Failed to generate PDF: ' + error.message);

        // Reset button on error
        const btn = event.target.closest('button');
        btn.innerHTML = '<i class="fas fa-download"></i> Download PDF';
        btn.disabled = false;
    }
}