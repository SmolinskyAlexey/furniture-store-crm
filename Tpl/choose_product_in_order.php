<?php
            $categoryTabs = "";
            $categories = \Models\Categories::getCategoriesWithProducts();
            foreach ($categories as $category) {
                $categoryTabs .= "<button class=\"category-tab\" data-category=\"{$category["id"]}\">{$category["name"]}</button>";
            }
            //<button class="category-tab" data-category="${cat.id}">${cat.name}</button>

?>

			<div id="modalProductSelect" class="modal-overlay" style="display: none;">					
                 <div class="modal fade" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="select-product-modal modal-content">
    
                            <div class="modal-header">
                                <div class="modal-title-and-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                    <h5 class="modal-title"><?php echo \System\Lang::getText('product_selection'); ?></h5>
                                </div>
                                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="window.closeProductSelectModal()">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
    
                            <div class="modal-body">              
        
                            <div class="products-step">
                                <div class="category-bar">
                                    <div class="category-tabs">
                                        <button class="category-tab active" data-category="all">
                                        <span class="tab-icon">📦</span>
                                        <span class="tab-text"><?php echo \System\Lang::getText('all_products'); ?></span>
                                    </button>

                                    <?php echo $categoryTabs; ?>

                                    </div>
                                    <div class="row filter-row-in-choose">
                                        <div>  
                                            <label class="in-stock-checkbox">
                                                <input style="width:15px;" type="checkbox" name="in_stock" style="margin-right: 5px;" checked> <?php echo \System\Lang::getText('in_stock'); ?>
                                            </label>
                                        </div>
                                        <div class="select-warehouse-choose-prod">
                                            <?php
                                            $filters = array(
                                                "select-warehouse"  => array("type" => "select", "title" => \System\Lang::getText('choose_warehouse'), 'value' => \System\Auth::$auth_user['warehouse_id']),
                                            );            
                                            echo \Controllers\_Base_::getFiltersHtml( $filters );
                                            ?>
                                        </div>
                                    </div>

                                    <div class="search-container">
                                        <div class="product-search-bar">
                                            <input type="text" class="search-input-with-clear search-input" placeholder="Поиск...">
                                            <button class="clear-btn" type="button">
                                                <svg width="20" height="20" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M15 5L5 15M5 5l10 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"></path>
                                                </svg>
                                            </button>
                                            <button class="search-btn" type="submit" aria-label="<?php echo \System\Lang::getText('search'); ?>"></button>
                                        </div>
                                    </div>

                                </div>       

                                <div class="product-grid animate-slide-up" id="productGrid">
                                <!-- Карточки товаров -->
                                
                                </div>

                                <!-- Пагинация карточек товаров -->

                                <div class="table-pagination hidden}" id="order-products-pagination">
                                    <svg class="prev-arrow" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="black" viewBox="0 0 24 24" style="cursor: pointer;">
                                        <path d="M11.41 7.41 10 6l-6 6 6 6 1.41-1.41L7.83 12l3.58-4.59z"></path>
                                        <path d="M17.41 7.41 16 6l-6 6 6 6 1.41-1.41L13.83 12l3.58-4.59z"></path>
                                    </svg>
                                    <span class="page-indicator">стр 1 из 1</span>
                                    <svg class="next-arrow" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="black" viewBox="0 0 24 24" style="cursor: pointer;">
                                        <path d="M12.59 16.59 14 18l6-6-6-6-1.41 1.41L16.17 12l-3.58 4.59z"></path>
                                        <path d="M6.59 16.59 8 18l6-6-6-6-1.41 1.41L10.17 12l-3.58 4.59z"></path>
                                    </svg>
                                </div>
                            </div>
        
                            </div>
    
                            <div class="modal-footer row aic jcsb">
                                <button type="button" class="btn btn-danger" onclick="window.closeProductSelectModal()"><?php echo \System\Lang::getText('cancel'); ?></button>
                            </div>
    
                        </div>
                    </div>
                 </div>
            </div>