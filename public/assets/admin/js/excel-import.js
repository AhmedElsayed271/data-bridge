/**
 * Excel Import Service (client side).
 * Reads an .xlsx/.csv file with SheetJS, normalizes the Arabic product
 * columns, and posts the rows as JSON to the server import endpoint.
 * Expected headers (any order): name_ar, description_ar, price, quantity, images
 * `images` accepts multiple URLs separated by commas, semicolons or new lines.
 */
const ExcelImportService = {
    parse: function (arrayBuffer) {
        return new Promise(function (resolve, reject) {
            if (typeof XLSX === 'undefined') {
                ExcelExportService.init();
                setTimeout(function () { ExcelImportService.parse(arrayBuffer).then(resolve, reject); }, 500);
                return;
            }

            const wb = XLSX.read(arrayBuffer, { type: 'array' });
            const ws = wb.Sheets[wb.SheetNames[0]];
            const rows = XLSX.utils.sheet_to_json(ws, { defval: '' });

            const normalize = function (row) {
                const pick = function () {
                    for (let i = 0; i < arguments.length; i++) {
                        const value = row[arguments[i]];
                        if (value !== undefined && value !== null && String(value).trim() !== '') return String(value).trim();
                    }
                    return '';
                };
                return {
                    name_ar: pick('name_ar', 'الاسم', 'Name'),
                    description_ar: pick('description_ar', 'الوصف', 'Description'),
                    price: pick('price', 'السعر'),
                    quantity: pick('quantity', 'الكمية'),
                    images: pick('images', 'صور', 'Image', 'الصورة', 'Image URL'),
                };
            };

            resolve(rows.map(normalize));
        });
    },

    import: function (file, url, onProgress, merchantId) {
        const report = function (percent) {
            if (typeof onProgress === 'function') onProgress(percent);
        };

        return new Promise(function (resolve, reject) {
            const reader = new FileReader();
            reader.onprogress = function (e) {
                if (e.lengthComputable) report(Math.round(e.loaded / e.total * 30));
            };
            reader.onload = function (e) {
                report(35);
                ExcelImportService.parse(e.target.result).then(function (rows) {
                    const nonEmpty = rows.filter(function (r) {
                        return r.name_ar || r.description_ar || r.price || r.quantity || r.images;
                    });
                    if (!nonEmpty.length) {
                        reject(new Error('EMPTY_FILE'));
                        return;
                    }

                    report(50);
                    const token = document.querySelector('meta[name="csrf-token"]')?.content
                        || document.querySelector('input[name="_token"]')?.value || '';
                    const cookieToken = (document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/) || [])[1];

                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', url);
                    xhr.setRequestHeader('Content-Type', 'application/json');
                    xhr.setRequestHeader('X-CSRF-TOKEN', token);
                    xhr.setRequestHeader('X-XSRF-TOKEN', cookieToken ? decodeURIComponent(cookieToken) : token);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.upload.onprogress = function (event) {
                        if (event.lengthComputable) {
                            report(50 + Math.round(event.loaded / event.total * 30));
                        }
                    };
                    xhr.onload = function () {
                        report(100);
                        try {
                            resolve(JSON.parse(xhr.responseText));
                        } catch (err) {
                            reject(err);
                        }
                    };
                    xhr.onerror = reject;
                    xhr.send(JSON.stringify({ _token: token, merchant_id: merchantId || null, rows: nonEmpty }));
                }).catch(reject);
            };
            reader.onerror = reject;
            reader.readAsArrayBuffer(file);
        });
    },
};
