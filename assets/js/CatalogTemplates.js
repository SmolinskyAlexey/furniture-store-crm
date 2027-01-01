window.CatalogTemplates = class {


    static renderCatalog(products = [], allow_edit = 0) {


        return products.map(product =>{
			
            let imagesHtml = '';
            if (product.images && product.images.length > 0) {
                imagesHtml = product.images.map(image => {
                    // Используем preview если есть, иначе full
                    const  imageUrl = image.preview || image.full;
                    return imageUrl ? `<img class="img-catalog" src="${imageUrl}"/>` : '';
                }).join('');
            }
			
            let attributesHTML = '';

            if(product.attributes){
                for (var i = 0; i < product.attributes.length; i++) {
                    attributesHTML += '<div class="attr_row"><div class="attr_name">'+product.attributes[i].attribute_name+':&nbsp;</div><div class="attr_value">'+product.attributes[i].attribute_value+'</div></div>\n';
                }
            }

            return `
			
            <tr>

                <td><span class="muted num">#${product.id}</span>${allow_edit ? ` <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('catalog', ${product.id})" title="Редактировать">✏️</button>` : ''}</td>

                <td>
                    ${imagesHtml}
					<div class="p-info">
						<div class="p-cat">${product.category}</div>
						<div class="p-name">${product.name}</div>
            			<div class="product-attributes">${attributesHTML}</div>
					</div>
                </td>

                
            	<td class="muted">${ui.money(product.source_price)}${Number(product.source_price) > 0 && Number(product.price) > 0 ? `<div class="p-sub">наценка ${Math.round((Number(product.price) - Number(product.source_price)) / Number(product.source_price) * 100)}%</div>` : ''}</td>
                <td><b>${ui.money(product.price)}</b></td>

                <td>${ui.stock(product.stock)}</td>

				`+(allow_edit ?  
					`<td class="actions-cell">
						
						<div class="actions-wrapper">
							<button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('orders', 0, {\'id\':${product.id},\'price\':${product.price},\'name\':\'${product.name}\',\'images\':\'${imagesHtml}\'} );" title="Продать">🛒</button>
						</div>
						
					</td>
                ` : ``)+`
            </tr>
			
            `

        }).join("");


    };


};
