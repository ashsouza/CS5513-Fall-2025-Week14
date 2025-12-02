import got from 'got';

    const dataURL = "https://dev-cs5513-fall2025-ashsouza.pantheonsite.io/wp-json/twentytwentyone-child/v1/largeparrots";

function sanitizeImageUrl(url) {
    if (!url || typeof url !== 'string') return '';
    const trimmed = url.trim();
    if (
        trimmed.startsWith('http://') ||
        trimmed.startsWith('https://') ||
        trimmed.startsWith('/')
    ) {
        return trimmed;
    }
    return '';
}

export async function getSortedLargeParrotPostsData() {
    // Get file path of posts
    // const filePath = path.join(dataDirectory, 'posts.json');

    // Read all data in the file
    // const jsonString = fs.readFileSync(filePath, 'utf-8');
    let jsonString;
    try {
        // next line use got snchronously to retrieve cia https our json data from wp site
        jsonString = await got(dataURL);
        console.log(jsonString.body);
    } catch (error) {
        jsonString.body = [];
        console.log(error);
    }

    // Parse json data into an object value
    // const jsonObject = JSON.parse(jsonString);
    const jsonObject = JSON.parse(jsonString.body);

    // Sort all data based on title properties
    jsonObject.sort(function (a, b) {
        // return a.title.localeCompare(b.title);
        return a.product_name.localeCompare(b.product_name);
    });

    // Return reconfigured array organized by id converted to a string
    return jsonObject.map(item => {
        return {
            // id: item.id.toString(),
            id: item.ID.toString(),
            title: item.product_name, // Map product_name to title
            date: item.post_date,
            content: item.description, // Map description to content
            featured_image: sanitizeImageUrl(item.product_image), // Map and sanitize product_image to featured_image
            price: item.price // Add price field
        }
    });
}

export async function getAllPostIds() {
    // Get file path of posts
    // const filePath = path.join(dataDirectory, 'posts.json');

    // Read all data in the file
    // const jsonString = fs.readFileSync(filePath, 'utf-8');

    let jsonString;
    try {
        // next line use got snchronously to retrieve cia https our json data from wp site
        jsonString = await got(dataURL);
        console.log(jsonString.body);
    } catch (error) {
        jsonString.body = [];
        console.log(error);
    }


    // Parse json data into an object value
    // const jsonObject = JSON.parse(jsonString);
    const jsonObject = JSON.parse(jsonString.body);

    // Return reconfigured array organized by id converted to a string
    // console.log(jsonObject);
    // return jsonObject.map(item => {
    return jsonObject.map(item => {
        return {
            params: {
                //id: item.id.toString()
                id: item.ID.toString()
            }
        }
    });
}

export async function getPostData(id) {
    // Get file path of posts
    // const filePath = path.join(dataDirectory, 'posts.json');

    // Read all data in the file
    // const jsonString = fs.readFileSync(filePath, 'utf-8');

    let jsonString;
    try {
        // next line use got snchronously to retrieve cia https our json data from wp site
        jsonString = await got(dataURL);
        console.log(jsonString.body);
    } catch (error) {
        jsonString.body = [];
        console.log(error);
    }

    // Parse json data into an object value
    // const jsonObject = JSON.parse(jsonString);
    const jsonObject = JSON.parse(jsonString.body);

    // Find single object value corresponding to the id value using the built in filter array object
    const objectReturned = jsonObject.filter(object => {
        // return object.id.toString() === id;
        return object.ID.toString() === id;
    });

    if (objectReturned.length === 0) {
        return {
            /*"id": ID,
            "title": 'Not found',
            "date": '',
            "contentHtml": 'Not found',
            "category": 'Not found',
            "username": 'Not found',
        }
    } else {
        return objectReturned[0];
    }*/
            id,
            title: 'Not found',
            date: '',
            contentHtml: 'Not found',
            category: 'Not found',
            username: 'Not found',
        };
    }

    const post = objectReturned[0];

    return {
        id: post.ID ? post.ID.toString() : id,
        title: post.product_name ?? post.title ?? 'Untitled', // Use product_name
        date: post.post_date ?? post.date ?? '',
        contentHtml: post.description ?? post.contentHtml ?? '', // Use description
        category: post.post_category ?? post.category ?? '',
        username: post.user_login ?? '',
        featured_image: sanitizeImageUrl(post.product_image ?? post.featured_image ?? ''), // Use and sanitize product_image
        price: post.price ?? '', // Add price
    };
}