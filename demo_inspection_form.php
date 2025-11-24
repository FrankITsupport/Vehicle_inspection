<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Inspection Form - Demo</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .demo-banner {
            background: #007bff;
            color: white;
            padding: 15px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .demo-banner h2 {
            margin: 0;
            font-size: 20px;
        }
        .demo-banner p {
            margin: 5px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="demo-banner">
        <h2>🚗 Vehicle Inspection System - Demo Mode</h2>
        <p>This is a demonstration of the enhanced inspection form design</p>
    </div>
    
    <div class="inspection-form-container">
        <div class="form-header">
            <h1>New Vehicle Inspection</h1>
            <p>Complete the form below to perform a vehicle inspection</p>
        </div>

        <form class="inspection-form" novalidate>
            <!-- Basic Information Section -->
            <div class="form-section">
                <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="vehicle_reg">Vehicle Registration *</label>
                            <input type="text" id="vehicle_reg" name="vehicle_reg" class="form-control" 
                                   placeholder="e.g. KBU 005M" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="odometer">Odometer Reading</label>
                            <input type="text" id="odometer" name="odometer" class="form-control" 
                                   placeholder="e.g. 116,323">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="fuel_amount">Amount Fueled (Litres)</label>
                            <input type="text" id="fuel_amount" name="fuel_amount" class="form-control" 
                                   placeholder="e.g. 40">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="inspection_date">Inspection Date *</label>
                            <input type="date" id="inspection_date" name="inspection_date" class="form-control" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="inspection_time">Inspection Time</label>
                            <input type="time" id="inspection_time" name="inspection_time" class="form-control" 
                                   value="<?php echo date('H:i'); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Inspection Checklist Section -->
            <div class="form-section">
                <h3><i class="fas fa-clipboard-check"></i> Inspection Checklist</h3>
                <p class="section-description">Please evaluate each item as "Yes" (good condition) or "No" (issues found)</p>
                
                <div class="checklist-table">
                    <table class="inspection-checklist">
                        <thead>
                            <tr>
                                <th class="item-desc">Item/Fault Description</th>
                                <th class="yes-no">Yes</th>
                                <th class="yes-no">No</th>
                                <th class="remarks-col">Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="checklist-item">
                                <td class="item-desc">Gauges (fuel, temperature and Dashboard warning light)</td>
                                <td class="yes-no"><input type="radio" name="gauges" value="yes"></td>
                                <td class="yes-no"><input type="radio" name="gauges" value="no"></td>
                                <td class="remarks-col"><input type="text" name="gauges_remarks" class="form-control remarks-input" placeholder=""></td>
                            </tr>
                            <tr class="checklist-item">
                                <td class="item-desc">Leaks (Oil, fuel tanks and water)- check underneath</td>
                                <td class="yes-no"><input type="radio" name="leaks" value="yes"></td>
                                <td class="yes-no"><input type="radio" name="leaks" value="no"></td>
                                <td class="remarks-col"><input type="text" name="leaks_remarks" class="form-control remarks-input" placeholder=""></td>
                            </tr>
                            <tr class="checklist-item">
                                <td class="item-desc">Lighting System (Headlights, Brake lights, turn lights, Hazards, Reflectors)</td>
                                <td class="yes-no"><input type="radio" name="lighting" value="yes"></td>
                                <td class="yes-no"><input type="radio" name="lighting" value="no"></td>
                                <td class="remarks-col"><input type="text" name="lighting_remarks" class="form-control remarks-input" placeholder=""></td>
                            </tr>
                            <tr class="checklist-item">
                                <td class="item-desc">Safety equipment (Fire extinguishers, reflective triangles)</td>
                                <td class="yes-no"><input type="radio" name="safety" value="yes"></td>
                                <td class="yes-no"><input type="radio" name="safety" value="no"></td>
                                <td class="remarks-col"><input type="text" name="safety_remarks" class="form-control remarks-input" placeholder=""></td>
                            </tr>
                            <tr class="checklist-item">
                                <td class="item-desc">Windscreen- check for cracks or other damage and wiper functionality</td>
                                <td class="yes-no"><input type="radio" name="windscreen" value="yes"></td>
                                <td class="yes-no"><input type="radio" name="windscreen" value="no"></td>
                                <td class="remarks-col"><input type="text" name="windscreen_remarks" class="form-control remarks-input" placeholder=""></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="form-section">
                <h3><i class="fas fa-comment"></i> Additional Comments</h3>
                <div class="form-group">
                    <label for="comments">Comments by Inspector/Driver</label>
                    <textarea id="comments" name="comments" class="form-control" rows="4" 
                              placeholder="Write any observations (e.g. check on fan belt...)"></textarea>
                </div>
            </div>

            <!-- Vehicle Condition Section -->
            <div class="form-section">
                <h3><i class="fas fa-clipboard-list"></i> Vehicle Condition Assessment</h3>
                
                <div class="condition-row">
                    <div class="condition-col">
                        <div class="form-group">
                            <label>Condition of vehicle acceptable?</label>
                            <select name="acceptable" class="form-control">
                                <option value="yes">YES</option>
                                <option value="no">NO</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="defects-row">
                    <div class="defects-col">
                        <div class="form-group">
                            <label for="defects_immediate">Defects noted above need to be repaired immediately</label>
                            <input type="text" id="defects_immediate" name="defects_immediate" class="form-control" 
                                   placeholder="Describe immediate repair needs">
                        </div>
                    </div>
                    <div class="defects-col">
                        <div class="form-group">
                            <label for="defects_days">Defects not urgent (within few days)</label>
                            <input type="text" id="defects_days" name="defects_days" class="form-control" 
                                   placeholder="Describe non-urgent repairs">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Photo Upload Section -->
            <div class="form-section">
                <h3><i class="fas fa-camera"></i> Vehicle Photos</h3>
                <p class="section-description">Upload up to 5 photos of the vehicle condition (optional)</p>
                
                <div class="photo-upload-container">
                    <div class="photo-upload-area" id="photoUploadArea">
                        <div class="upload-placeholder">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <h4>Drag & Drop Photos Here</h4>
                            <p>or <button type="button" class="btn-link" onclick="document.getElementById('photoInput').click()">browse files</button></p>
                            <p class="upload-info">Max 5MB per file, JPG/PNG/GIF only</p>
                        </div>
                    </div>
                    
                    <input type="file" id="photoInput" name="photos[]" multiple accept="image/*" style="display: none;">
                    
                    <div class="photo-preview-container" id="photoPreviewContainer"></div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="form-actions">
                <a href="auth/login.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save"></i> Submit Inspection (Demo)
                </button>
            </div>
        </form>
    </div>

    <script>
        // Demo functionality - just show alerts
        document.querySelector('.inspection-form').addEventListener('submit', function(e) {
            e.preventDefault();
            alert('This is a demo version. In the full system, this would submit the inspection to the database.');
        });
        
        // Photo upload demo functionality
        const photoInput = document.getElementById('photoInput');
        const photoUploadArea = document.getElementById('photoUploadArea');
        const photoPreviewContainer = document.getElementById('photoPreviewContainer');
        const MAX_PHOTOS = 5;
        let selectedFiles = [];

        function updatePhotoPreview() {
            photoPreviewContainer.innerHTML = '';
            
            selectedFiles.forEach((file, index) => {
                const previewDiv = document.createElement('div');
                previewDiv.className = 'photo-preview';
                previewDiv.innerHTML = `
                    <img src="${URL.createObjectURL(file)}" alt="Preview">
                    <button type="button" class="remove-photo" onclick="removePhoto(${index})">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="photo-info">
                        <span class="photo-name">${file.name}</span>
                        <span class="photo-size">${formatFileSize(file.size)}</span>
                    </div>
                `;
                photoPreviewContainer.appendChild(previewDiv);
            });
        }

        function removePhoto(index) {
            selectedFiles.splice(index, 1);
            updatePhotoPreview();
            updateFileInput();
        }

        function updateFileInput() {
            const dt = new DataTransfer();
            selectedFiles.forEach(file => dt.items.add(file));
            photoInput.files = dt.files;
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        photoInput.addEventListener('change', function(e) {
            const files = Array.from(e.target.files);
            
            files.forEach(file => {
                if (selectedFiles.length < MAX_PHOTOS) {
                    selectedFiles.push(file);
                }
            });
            
            updatePhotoPreview();
        });

        // Drag and drop functionality
        photoUploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('drag-over');
        });

        photoUploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
        });

        photoUploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            const files = Array.from(e.dataTransfer.files);
            
            files.forEach(file => {
                if (selectedFiles.length < MAX_PHOTOS) {
                    selectedFiles.push(file);
                }
            });
            
            updatePhotoPreview();
        });
    </script>
</body>
</html>