<?php
$sdgOptions = $sdgOptions ?? [
    1 => 'No Poverty',
    2 => 'Zero Hunger',
    3 => 'Good Health and Well-being',
    4 => 'Quality Education',
    5 => 'Gender Equality',
    6 => 'Clean Water and Sanitation',
    7 => 'Affordable and Clean Energy',
    8 => 'Decent Work and Economic Growth',
    9 => 'Industry, Innovation and Infrastructure',
    10 => 'Reduced Inequalities',
    11 => 'Sustainable Cities and Communities',
    12 => 'Responsible Consumption and Production',
    13 => 'Climate Action',
    14 => 'Life Below Water',
    15 => 'Life on Land',
    16 => 'Peace, Justice and Strong Institutions',
    17 => 'Partnerships for the Goals',
];

$postTypeOptions = $postTypeOptions ?? [
    'news' => 'News Article',
    'event' => 'ACLC Event',
    'announcement' => 'Announcement',
    'advisory' => 'Advisory',
    'achievement' => 'Achievement',
    'activity' => 'Campus Activity',
];
?>

<div class="modal fade" id="newPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary me-2"></i>Create New Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="newPostForm">
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Title</label><input type="text" name="title" class="form-control bg-light" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold small">Category</label>
                            <select name="type" id="postTypeSelect" class="form-select bg-light">
                                <?php foreach ($postTypeOptions as $typeValue => $typeLabel): ?>
                                    <option value="<?= htmlspecialchars($typeValue) ?>"><?= htmlspecialchars($typeLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold small">Visibility</label>
                            <select name="visibility" class="form-select bg-light">
                                <option value="public" selected>Public - visible to everyone</option>
                                <option value="private">Private - logged-in users only</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold small">SDG Indicators</label>
                            <div class="dropdown sdg-checkbox-dropdown" data-summary-target="newSdgSummary">
                                <button class="btn sdg-dropdown-toggle dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                    <span id="newSdgSummary">SDG 4 selected</span>
                                </button>
                                <div class="dropdown-menu sdg-dropdown-menu shadow-sm">
                                    <?php foreach ($sdgOptions as $sdgNumber => $sdgTitle): ?>
                                        <label class="dropdown-item sdg-checkbox-option">
                                            <input class="form-check-input" type="checkbox" name="sdg_indicator[]" value="<?= $sdgNumber ?>">
                                            <span>SDG <?= $sdgNumber ?> - <?= htmlspecialchars($sdgTitle) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="form-text small">Select one or more SDG indicators.</div>
                        </div>
                    </div>
                    <div class="mb-3" id="eventDateContainer" style="display: none;"><label class="form-label text-secondary fw-semibold small">Actual Event Date <span class="text-danger">*</span></label><input type="date" name="event_date" class="form-control bg-light"></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Cover Images</label><input type="file" name="post_image[]" id="postImageInput" class="form-control bg-light" accept="image/*" multiple></div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Schedule Post <span class="text-muted fw-normal">(Optional)</span></label><input type="datetime-local" name="scheduled_date" class="form-control bg-light"></div>
                    </div>
                    <div id="postImagePreview" class="post-upload-preview d-none mb-3"></div>
                    <div class="mb-0"><label class="form-label text-secondary fw-semibold small">Content</label><textarea name="content" class="form-control bg-light" rows="5" required></textarea></div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="bi bi-send-fill me-2"></i>Publish Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Add Student Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="addStudentForm">
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">First Name</label><input type="text" name="first_name" class="form-control bg-light" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Last Name</label><input type="text" name="last_name" class="form-control bg-light" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">USN (Username)</label><input type="text" name="username" class="form-control bg-light" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Email</label><input type="email" name="email" class="form-control bg-light" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold small">Year Level</label>
                            <select name="year_level" class="form-select bg-light" required>
                                <option value="Grade 11">Grade 11</option>
                                <option value="Grade 12">Grade 12</option>
                                <option value="1st Year">1st Year</option>
                                <option value="2nd Year">2nd Year</option>
                                <option value="3rd Year">3rd Year</option>
                                <option value="4th Year">4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Section</label><input type="text" name="section" class="form-control bg-light" required></div>
                    </div>
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Password</label><input type="password" name="password" class="form-control bg-light" required></div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white rounded-pill px-4 fw-bold">Create Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Student Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editStudentForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="edit_user_id" id="editUserId">
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">First Name</label><input type="text" name="edit_firstname" id="editFirstName" class="form-control bg-light" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Last Name</label><input type="text" name="edit_lastname" id="editLastName" class="form-control bg-light" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">USN (Username)</label><input type="text" name="edit_username" id="editUsername" class="form-control bg-light" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Email</label><input type="email" name="edit_email" id="editEmail" class="form-control bg-light" required></div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-secondary fw-semibold small">Year Level</label>
                            <select name="edit_year" id="editYear" class="form-select bg-light" required>
                                <option value="Grade 11">Grade 11</option>
                                <option value="Grade 12">Grade 12</option>
                                <option value="1st Year">1st Year</option>
                                <option value="2nd Year">2nd Year</option>
                                <option value="3rd Year">3rd Year</option>
                                <option value="4th Year">4th Year</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label text-secondary fw-semibold small">Section</label><input type="text" name="edit_section" id="editSection" class="form-control bg-light" required></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold small">New Password <span class="text-muted fw-normal">(Leave blank to keep current)</span></label>
                        <input type="password" name="edit_password" class="form-control bg-light">
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Campus Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editPostForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="edit_id" id="editPostId">
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Title</label><input type="text" name="title" id="editPostTitle" class="form-control bg-light" required></div>
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold small">Category</label>
                        <select name="type" id="editPostType" class="form-select bg-light">
                            <?php foreach ($postTypeOptions as $typeValue => $typeLabel): ?>
                                <option value="<?= htmlspecialchars($typeValue) ?>"><?= htmlspecialchars($typeLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold small">Visibility</label>
                        <select name="visibility" id="editPostVisibility" class="form-select bg-light">
                            <option value="public">Public - visible to everyone</option>
                            <option value="private">Private - logged-in users only</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary fw-semibold small">SDG Indicators</label>
                        <div class="dropdown sdg-checkbox-dropdown" data-summary-target="editSdgSummary">
                            <button class="btn sdg-dropdown-toggle dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <span id="editSdgSummary">Select SDGs</span>
                            </button>
                            <div class="dropdown-menu sdg-dropdown-menu shadow-sm" id="editSdgIndicator">
                                <?php foreach ($sdgOptions as $sdgNumber => $sdgTitle): ?>
                                    <label class="dropdown-item sdg-checkbox-option">
                                        <input class="form-check-input" type="checkbox" name="sdg_indicator[]" value="<?= $sdgNumber ?>">
                                        <span>SDG <?= $sdgNumber ?> - <?= htmlspecialchars($sdgTitle) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="form-text small">Select one or more SDG indicators.</div>
                    </div>
                    <div class="mb-3" id="editEventDateContainer" style="display: none;"><label class="form-label text-secondary fw-semibold small">Actual Event Date</label><input type="date" name="event_date" id="editEventDate" class="form-control bg-light"></div>
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Content</label><textarea name="content" id="editPostContent" class="form-control bg-light" rows="6" required></textarea></div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editBulletinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold">Edit Urgent Bulletin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editBulletinForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="edit_xml_id" id="editXmlId">
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Category</label><input type="text" name="xml_category" id="editXmlCategory" class="form-control bg-light" required></div>
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Title</label><input type="text" name="xml_title" id="editXmlTitle" class="form-control bg-light" required></div>
                    <div class="mb-3"><label class="form-label text-secondary fw-semibold small">Description</label><input type="text" name="xml_description" id="editXmlDescription" class="form-control bg-light" required></div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
