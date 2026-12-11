$('.typed').each(function(i, e) {
    $(this).attr('id', 'typed-' + i);
    new TypeIt('#typed-' + i, {
        strings: $(this).data('lines'),
        speed: 100,
        nextStringDelay: [500, 4000],
        breakLines: false,
        loop: true
    }); 
});

$('.form-contact').submit(function() {
   var $form = $(this);
   
   $.ajax({
        type: "POST",
        url: $form.attr('action'),
        data: $form.serialize(),
        dataType: 'json',
        success: function(response) {
            if(response.status == 'ok') {
                $form.html('<h2>Thanks!</h2>Your inquiry has been sent. We will be in touch shortly.');
            }else {
                $form.html('<h2>Oops!</h2>Something went wrong and your inquiry was not sent. Please contact us at <strong>855-KPGROUP</strong> or <a href="mailto:info@keypressgroup.com">info@keypressgroup.com</a>.');
            }
       }
    });
   
   return false;
    
});