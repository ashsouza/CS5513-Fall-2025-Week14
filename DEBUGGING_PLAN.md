# Debugging Plan: mediumparrots/[id] Route Error

## Problem Statement
The `/mediumparrots/[id]` route is throwing a Next.js error: **"The default export is not a React Component"**. This suggests that either:
1. The component is not being exported correctly
2. `getStaticProps` is failing and returning invalid data
3. The data transformation from the API endpoint is causing issues

## Endpoint Data Structure
The endpoint `https://dev-cs5513-fall2025-ashsouza.pantheonsite.io/wp-json/twentytwentyone-child/v1/mediumparrots` returns:
```json
[{
  "ID": "102",
  "post_date": "2025-12-03 03:47:57",
  "post_title": "Medium Parrot",
  "product_name": "Medium Parrot Berries",
  "price": "7",
  "description": "<p>...</p>",
  "sku": "2654913251"
}]
```

## Step-by-Step Debugging Plan

### Phase 1: Verify Data Flow
**Goal**: Confirm that data is being fetched and transformed correctly

1. **Check `getAllPostIds()` return value**
   - Add console.log in `getAllPostIds()` to verify it returns the correct path structure
   - Verify the ID format matches what's expected (should be "102" as string)
   - Expected return: `[{ params: { id: "102" } }]`

2. **Check `getPostData(id)` return value**
   - Add console.log in `getPostData()` to see what's being returned
   - Test with ID "102" specifically
   - Verify all required fields are present: `id`, `title`, `date`, `contentHtml`, `sku`, `price`
   - Check if `getPostData` might return `undefined` or throw an error

3. **Verify API response parsing**
   - Check if `JSON.parse(jsonString.body)` is working correctly
   - Verify the array structure matches expectations
   - Check for any parsing errors in the try-catch block

### Phase 2: Identify Data Mismatches
**Goal**: Find discrepancies between API data and component expectations

4. **Compare endpoint data vs. component requirements**
   - Component expects: `postData.title`, `postData.date`, `postData.contentHtml`, `postData.sku`, `postData.price`, `postData.username`
   - API provides: `product_name`, `post_date`, `description`, `sku`, `price`, `ID`
   - Verify mapping in `getPostData()`:
     - `title` ← `product_name` ✓
     - `date` ← `post_date` ✓
     - `contentHtml` ← `description` ✓
     - `sku` ← `sku` ✓
     - `price` ← `price` ✓
     - `username` ← ??? (not in API response - might be undefined)

5. **Check for missing/null values**
   - The component accesses `postData.title` without null checks
   - If `getPostData()` returns undefined or null, the component will crash
   - Verify `getPostData()` always returns an object, even when no match is found

### Phase 3: Error Handling Analysis
**Goal**: Identify where errors might be silently failing

6. **Check error handling in `getPostData()`**
   - If `jsonString.body` is empty array `[]` in catch block, `JSON.parse([])` will fail
   - If `objectReturned.length === 0`, function returns early - verify this path
   - Check if the function might return `undefined` in any code path

7. **Verify `getStaticProps` error handling**
   - If `getPostData()` throws an error, `getStaticProps` might fail silently
   - Add try-catch in `getStaticProps` to catch and log errors
   - Verify that `postData` is always defined before passing to component

### Phase 4: Component Rendering Issues
**Goal**: Check if component is receiving invalid props

8. **Add defensive checks in component**
   - Add null/undefined checks for `postData`
   - Verify `postData.title` exists before using it
   - Check if `postData.contentHtml` is valid HTML string

9. **Check for runtime errors in component**
   - The `Date` component might fail if `postData.date` is in wrong format
   - `dangerouslySetInnerHTML` might fail if `contentHtml` is not a string
   - Verify all accessed properties exist on `postData` object

### Phase 5: Comparison with Working Route
**Goal**: Compare with `largeparrots/[id]` which presumably works

10. **Compare implementations**
    - Compare `mediumparrots-json.js` vs `largeparrots-json.js` line by line
    - Compare `mediumparrots/[id].js` vs `largeparrots/[id].js`
    - Check if there are any subtle differences

11. **Test endpoint responses**
    - Compare the actual API responses from both endpoints
    - Verify data structures are identical
    - Check if mediumparrots endpoint returns data in different format

## Specific Issues to Investigate

### Issue 1: Empty Array Handling
In `mediumparrots-json.js`, line 17 and 58:
```javascript
jsonString.body = [];  // This is wrong - should be "[]"
```
If error occurs, `jsonString.body = []` sets it to an empty array, but `JSON.parse([])` will fail. Should be `jsonString.body = "[]"`.

### Issue 2: Missing Return Statement
In `getPostData()`, verify that all code paths return a value. The function should never return `undefined`.

### Issue 3: Component Prop Validation
The component doesn't handle the case where `postData` might be `undefined` or `null`. If `getStaticProps` fails, `postData` won't be defined.

## Recommended Immediate Actions

1. **Add logging to `getPostData()`**:
   ```javascript
   console.log('getPostData called with id:', id);
   console.log('jsonObject:', jsonObject);
   console.log('objectReturned:', objectReturned);
   console.log('Returning:', post);
   ```

2. **Add error handling to `getStaticProps()`**:
   ```javascript
   export async function getStaticProps({ params }) {
     try {
       const postData = await getPostData(params.id);
       if (!postData) {
         return { notFound: true };
       }
       return { props: { postData } };
     } catch (error) {
       console.error('Error in getStaticProps:', error);
       return { notFound: true };
     }
   }
   ```

3. **Add null checks in component**:
   ```javascript
   export default function Post({ postData }) {
     if (!postData) {
       return <Layout><h1>Post not found</h1></Layout>;
     }
     // ... rest of component
   }
   ```

4. **Fix empty array handling** in error catch blocks (should be `"[]"` not `[]`)

5. **Test the endpoint directly** to verify it returns valid JSON

## Expected Root Causes (Ranked by Likelihood)

1. **`getPostData()` returning undefined** - Most likely if filter returns empty array and early return path has issues
2. **Error in JSON parsing** - If catch block sets `jsonString.body = []` instead of `"[]"`
3. **Missing data fields** - If API response structure differs from expectations
4. **`getStaticProps` failing silently** - If error occurs but isn't caught
5. **Component receiving undefined postData** - If props aren't validated

